import {inject, onMounted, onUnmounted} from 'vue';
import {onBeforeRouteLeave, useRouter} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';

/**
 * Asks whether to go on although something was not saved.
 *
 * @param {Object} [texts] - See useLeaveGuard()
 * @returns {Promise<boolean>}
 */
export function askToLeave(texts = {}) {
	const {t} = useLocalize();
	const {openDialog} = useModal();

	return new Promise((resolve) => {
		openDialog({
			title: texts.title ?? t('common.warning'),
			message: texts.message ?? t('form.dataHasChanged'),
			modalStyle: 'negative',
			actions: [
				{
					label: texts.leaveLabel ?? t('common.yes'),
					isWarnable: true,
					callback: (close) => {
						resolve(true);
						close();
					},
				},
				{
					label: texts.stayLabel ?? t('common.no'),
					callback: (close) => close(),
				},
			],
			// Whatever way it was closed. After the first answer this has no effect.
			close: () => resolve(false),
		});
	});
}

/**
 * Asks before a page is left on which something was not saved.
 *
 * For the component of a route.
 *
 * @param {Function} hasChanges - Whether there is something to lose
 * @param {Object} [texts] - `title`, `message`, `leaveLabel` and `stayLabel` of the question
 */
export function useLeaveGuard(hasChanges, texts = {}) {
	onBeforeRouteLeave(() => !hasChanges() || askToLeave(texts));
	useUnloadGuard(hasChanges);
}

/**
 * The same for what is in a side panel: asks when the panel is closed, and when
 * the address changes to that of something else.
 *
 * @param {Function} hasChanges - See useLeaveGuard()
 * @param {Function} isSamePlace - `(to, from) => boolean`, whether it still shows after the change of the address
 */
export function usePanelLeaveGuard(hasChanges, isSamePlace) {
	const closeModal = inject('closeModal', () => {});
	const registerCloseCallback = inject('registerCloseCallback', null);
	/** When the panel is closed the address changes as well, which is no second question. */
	let mayLeave = false;

	async function ask() {
		mayLeave = await askToLeave();
		return mayLeave;
	}

	const unregister = [
		useRouter().beforeEach(
			(to, from) => mayLeave || !hasChanges() || isSamePlace(to, from) || ask(),
		),
		registerCloseCallback?.(() => {
			const canClose = mayLeave || !hasChanges();
			if (!canClose) {
				ask().then((isWanted) => isWanted && closeModal());
			}
			return canClose;
		}),
	];
	onUnmounted(() => unregister.forEach((end) => end?.()));
	useUnloadGuard(hasChanges);
}

/** Closing the window or loading it again. The browser asks with its own words. */
function useUnloadGuard(hasChanges) {
	function onBeforeUnload(event) {
		if (hasChanges()) {
			event.preventDefault();
		}
	}
	onMounted(() => window.addEventListener('beforeunload', onBeforeUnload));
	onUnmounted(() => window.removeEventListener('beforeunload', onBeforeUnload));
}
