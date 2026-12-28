import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';

/** Asks before something is deleted or switched off, and then does it. */
export function useConfirmedRequest() {
	const {t} = useLocalize();
	const {openDialog} = useModal();

	/**
	 * @param {Object} request
	 * @param {string} request.title
	 * @param {string} request.message - May have HTML, so escape what others wrote
	 * @param {string} request.path - Of the API, below the journal
	 * @param {string} [request.method]
	 * @param {Object} [request.body]
	 * @param {string} [request.confirmLabel]
	 * @param {string} [request.modalStyle]
	 * @param {Function} request.onDone - Is called with the answer when it was successful
	 * @param {Function} [request.onClosed] - Is called in any case, when the question is gone
	 */
	function confirmRequest({
		title,
		message,
		path,
		method = 'DELETE',
		body,
		confirmLabel = t('common.yes'),
		modalStyle = 'negative',
		onDone,
		onClosed = () => {},
	}) {
		const {fetch, data, isSuccess} = useFetch(useUrl(path).apiUrl, {
			method,
			body,
		});

		openDialog({
			title,
			message,
			modalStyle,
			close: onClosed,
			actions: [
				{
					label: confirmLabel,
					isWarnable: modalStyle === 'negative',
					isPrimary: modalStyle !== 'negative',
					callback: async (close) => {
						await fetch();
						close();
						if (isSuccess.value) {
							await onDone(data.value?.data);
						} else {
							// The message about the error took the place of the question.
							onClosed();
						}
					},
				},
				{label: t('common.cancel'), callback: (close) => close()},
			],
		});
	}

	return {confirmRequest};
}
