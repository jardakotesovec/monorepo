import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import BuiltFormModal from '@/components/FormModal/BuiltFormModal.vue';

/**
 * Opens a form in a side panel, and closes it when the form was saved. The panel
 * asks before it is closed with changes that were not saved.
 */
export function useFormModal() {
	const {t} = useLocalize();
	const {openSideModal} = useModal();
	const {notify} = useNotify();

	/**
	 * @param {Object} options
	 * @param {string} options.id - The name of the form, with which plugins find it
	 * @param {string} options.title
	 * @param {string} [options.description]
	 * @param {Function} options.build - See BuiltForm
	 * @param {Object} [options.context] - See BuiltForm
	 * @param {string|Function|null} [options.message] - What to say after saving, or what returns it, if not that the changes were saved; null to say nothing
	 * @param {Function} [options.onSaved] - Is called with the answer of the API
	 */
	function openForm({message = t('common.changesSaved'), onSaved, ...props}) {
		openSideModal(BuiltFormModal, {
			...props,
			onSaved: (saved) => {
				const text = typeof message === 'function' ? message() : message;
				if (text) {
					notify(text, 'success');
				}
				return onSaved?.(saved);
			},
		});
	}

	return {openForm};
}
