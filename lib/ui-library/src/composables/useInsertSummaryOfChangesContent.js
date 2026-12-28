import InsertSummaryOfChangesModal from '@/components/InsertSummaryOfChanges/InsertSummaryOfChangesModal.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';

/**
 * Gives a rich text field a button to insert what the authors wrote about
 * their revisions. They write it in no particular language, so it goes into
 * that of the submission; the editor translates the others.
 *
 * @param {Object} form The functions of useForm()
 * @param {string} fieldName
 * @param {{id: number, locale: string}} submission
 */
export function useInsertSummaryOfChangesContent(
	{getField, getValue, setValue},
	fieldName,
	{id: submissionId, locale},
) {
	const {openSideModal} = useModal();
	const {t} = useLocalize();

	const field = getField(fieldName);
	field.toolbar = `${field.toolbar} | insertcontent`;
	field.init = {
		setup: (editor) => {
			// useField makes the id: "{form}-{field}-control-{language}"
			if (editor.id.endsWith(`-control-${locale}`)) {
				editor.ui.registry.addButton('insertcontent', {
					text: t('common.insertContent'),
					onAction: openInsertModal,
				});
			}
		},
	};

	function openInsertModal() {
		openSideModal(InsertSummaryOfChangesModal, {
			submissionId,
			onInsert: (html) => {
				const present = getValue(fieldName) ?? {};
				setValue(fieldName, {
					...present,
					[locale]: (present[locale] || '') + html,
				});
			},
		});
	}
}
