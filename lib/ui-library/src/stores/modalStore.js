import {defineStore} from 'pinia';
import {computed, markRaw, ref} from 'vue';
import {t} from '@/utils/i18n';
import {useProgressStore} from '@/stores/progressStore';

/** Nobody is signed in, or the page is from before they signed in again (its CSRF token is not valid). */
const SESSION_ENDED = [401, 419];

/** In milliseconds. So long a closed side modal stays, to slide out with its content. */
const CLOSING_TIME = 450;

/** What is over the page: side modals, one over the other, and one dialog over them. ModalManager.vue shows them. */
export const useModalStore = defineStore('modal', () => {
	const progressStore = useProgressStore();

	/** From the lowest to the highest: `{id, component, props, onClose, isOpen, dataChanged}` */
	const sideModals = ref([]);
	const openSideModals = computed(() =>
		sideModals.value.filter(({isOpen}) => isOpen),
	);
	let lastSideModalId = 0;

	/**
	 * @param {Object|string} component - The component, or the name of one that is registered
	 * @param {Object} props - For the component
	 * @param {Object} options
	 * @param {Function} options.onClose - Is called with `{dataChanged}` after the modal was closed
	 */
	function openSideModal(component, props = {}, {onClose} = {}) {
		const modal = {
			id: ++lastSideModalId,
			component: typeof component === 'string' ? component : markRaw(component),
			props,
			onClose,
			isOpen: true,
			dataChanged: false,
		};
		// One that is just closing makes room at once.
		sideModals.value = [...openSideModals.value, modal];
	}

	/** Something was saved, so what is below the modal has to load again. Level 1 is the lowest. */
	function markModalDataChanged(level) {
		const modal = sideModals.value[level - 1];
		if (modal) {
			modal.dataChanged = true;
		}
	}

	/** Does nothing if it is not open. */
	function closeSideModal(component) {
		const modal = openSideModals.value.find(
			(modal) => modal.component === component,
		);
		return closeSideModalById(modal?.id);
	}

	/** Those over it are closed with it. */
	async function closeSideModalById(id) {
		const index = openSideModals.value.findIndex((modal) => modal.id === id);
		if (index === -1) {
			return;
		}
		const parent = openSideModals.value[index - 1];
		const closed = openSideModals.value.slice(index);
		const dataChanged = closed.some((modal) => modal.dataChanged);

		closed.forEach((modal) => (modal.isOpen = false));
		if (dataChanged && parent) {
			parent.dataChanged = true;
		}
		setTimeout(() => {
			sideModals.value = sideModals.value.filter(
				(modal) => !closed.includes(modal),
			);
		}, CLOSING_TIME);

		// Nobody should work with what is about to load again.
		if (dataChanged) {
			progressStore.startFullScreenSpinner();
		}
		try {
			await closed[0].onClose?.({dataChanged});
		} finally {
			if (dataChanged) {
				progressStore.stopFullScreenSpinner();
			}
		}
	}

	/** `{id, props}`, or null. There is only one: another one replaces it. */
	const dialog = ref(null);
	/** So many side modals are below the dialog. */
	const dialogLevel = computed(() => openSideModals.value.length);
	let lastDialogId = 0;

	/** @param {Object} props - Those of Dialog.vue */
	function openDialog(props) {
		if (props.bodyComponent) {
			props = {...props, bodyComponent: markRaw(props.bodyComponent)};
		}
		dialog.value = {id: ++lastDialogId, props};
	}

	/**
	 * With an id only if this dialog is still open: a dialog that was replaced, e.g. by the
	 * message about the error of the request it started, must not close the one after it.
	 */
	function closeDialog(id = dialog.value?.id) {
		if (id === dialog.value?.id) {
			dialog.value = null;
		}
	}

	/** For a request that failed. */
	function openDialogNetworkError(fetchError) {
		if (SESSION_ENDED.includes(fetchError?.status)) {
			openDialogSessionEnded();
			return;
		}

		openDialog({
			title: t('common.error'),
			message: fetchError?.data?.detail || t('common.unknownError'),
			actions: [{label: t('common.ok'), callback: (close) => close()}],
			modalStyle: 'negative',
		});
	}

	/** It does not load the page by itself: what was not saved is lost with the page. */
	function openDialogSessionEnded() {
		openDialog({
			title: t('user.login'),
			message: t('account.sessionEnded'),
			actions: [
				{
					label: t('account.sessionEnded.reload'),
					isPrimary: true,
					callback: () => window.location.reload(),
				},
				{label: t('common.cancel'), callback: (close) => close()},
			],
			modalStyle: 'primary',
		});
	}

	return {
		sideModals,
		openSideModal,
		closeSideModal,
		closeSideModalById,
		markModalDataChanged,
		dialog,
		dialogLevel,
		openDialog,
		closeDialog,
		openDialogNetworkError,
	};
});
