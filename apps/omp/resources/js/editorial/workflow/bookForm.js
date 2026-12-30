import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';

export const getWorkTypes = () => [
	{
		value: 'monograph',
		name: t('common.publication'),
		label: t('submission.workflowType.authoredWork'),
	},
	{
		value: 'editedVolume',
		name: t('submission.workflowType.editedVolume.label'),
		label: t('submission.workflowType.editedVolume'),
	},
];

/** What holds for a book in all its versions: who writes the chapters, and whether these have dates */
export function buildBookForm(form, submission) {
	form.initEmptyForm('book', {
		action: useUrl(`submissions/${submission.id}/book`).apiUrl.value,
		method: 'PATCH',
		spacingVariant: 'fullWidth',
	});
	form.addPage('default', {
		submitButton: {label: t('common.save')},
		cancelButton: {label: t('common.cancel')},
	});
	form.addGroup('default');
	form.addFieldOptions('workType', 'radio', {
		label: t('submission.workflowType'),
		options: getWorkTypes(),
		isRequired: true,
		value: submission.workType,
	});
	form.addFieldOptions('hasChapterDates', 'radio', {
		label: t('submission.catalogEntry.chapterPublicationDates'),
		options: [
			{
				value: false,
				label: t('submission.catalogEntry.disableChapterPublicationDates'),
			},
			{
				value: true,
				label: t('submission.catalogEntry.enableChapterPublicationDates'),
			},
		],
		value: submission.hasChapterDates,
	});
}
