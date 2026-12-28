import {onScopeDispose, ref} from 'vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {createAutosaveQueue} from './autosaveQueue.js';

const Invalid = [400, 422];
const Final = [404, 409, 410];
/** No connection, too many requests or an error of the server */
const isTemporary = (status) => !status || status === 429 || status >= 500;

/**
 * Saves the forms of the wizard while somebody types.
 *
 * @param {Object} options
 * @param {string} options.key - Under which the browser keeps what has not arrived
 * @param {Function} options.getTarget - `(name) => ({path, method})` of a part of the submission
 * @param {Function} options.onSaved - `(name, data)`, with the answer of the API
 * @param {Function} options.onRefused - `(name, problem, body)`, for invalid values
 */
export function useWizardAutosave({key, getTarget, onSaved, onRefused}) {
	const {t} = useLocalize();
	const {openDialog} = useModal();
	const {relativeStringTimeFromNow} = useDate();

	/** idle, saving, saved, failed or forbidden */
	const status = ref('idle');
	const lastSaved = ref(null);
	/** The API said why it does not answer, e.g. that somebody has to log in. Once is enough. */
	let hasExplained = false;

	async function send(name, body) {
		let errorStatus = null;
		const {path, method} = getTarget(name);
		const {fetch, data, isSuccess, validationError} = useFetch(
			useUrl(path).apiUrl,
			{
				method,
				body,
				expectValidationError: true,
				onError: ({status}) => {
					errorStatus = status;
					if (Invalid.includes(status)) {
						return false;
					}
					// The page says that it tries again. A window each time would be in the way.
					const isSilent = isTemporary(status) || hasExplained;
					hasExplained ||= !isTemporary(status);
					return isSilent;
				},
			},
		);
		await fetch();

		if (isSuccess.value) {
			hasExplained = false;
			onSaved(name, data.value?.data);
			return {outcome: 'saved'};
		}
		if (validationError.value) {
			onRefused(name, validationError.value, body);
			return {
				outcome: 'refused',
				names: Object.keys(validationError.value.errors ?? {}).map(
					(property) => property.split('.')[0],
				),
			};
		}
		// What is gone or closed does not come back, and who is logged out has to log in first.
		return {
			outcome: Final.includes(errorStatus)
				? 'refused'
				: isTemporary(errorStatus)
					? 'failed'
					: 'forbidden',
		};
	}

	const queue = createAutosaveQueue({
		send,
		storage: {
			write: (stored) =>
				storage((it) => it.setItem(key, JSON.stringify(stored))),
			clear: () => storage((it) => it.removeItem(key)),
		},
		onStatus: (now) => {
			status.value = now;
			if (now === 'saved') {
				lastSaved.value = Date.now();
			}
		},
	});
	onScopeDispose(queue.stop);

	/**
	 * Asks what to do with changes of the last visit that did not arrive.
	 * They are saved before the page reads the submission.
	 */
	function restore() {
		const stored = storage((it) => JSON.parse(it.getItem(key)));
		if (!stored?.changes) {
			return Promise.resolve();
		}
		return new Promise((resolve) => {
			openDialog({
				title: t('common.unsavedChanges'),
				message: t('common.unsavedChangesMessage', {
					when: relativeStringTimeFromNow(stored.timestamp),
				}),
				modalStyle: 'primary',
				isDismissible: false,
				actions: [
					{
						label: t('common.yes'),
						isPrimary: true,
						callback: async (close) => {
							Object.entries(stored.changes).forEach(([name, body]) =>
								queue.add(name, body),
							);
							await queue.flush();
							close();
							resolve();
						},
					},
					{
						label: t('common.discardChanges'),
						isWarnable: true,
						callback: (close) => {
							storage((it) => it.removeItem(key));
							close();
							resolve();
						},
					},
				],
			});
		});
	}

	return {
		status,
		lastSaved,
		save: queue.add,
		flush: queue.flush,
		getWaiting: queue.getWaiting,
		hasWaiting: queue.hasWaiting,
		discard: queue.discard,
		restore,
	};
}

/** Some browsers do not let pages keep anything. Then it is only saved on the server. */
function storage(use) {
	try {
		return use(window.localStorage);
	} catch {
		return null;
	}
}
