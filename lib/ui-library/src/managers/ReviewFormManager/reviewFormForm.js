import {TEXT_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The title and instructions of a review form; without one, of a new one */
export function buildReviewFormForm(form, reviewForm) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		reviewForm ? `reviewForms/${reviewForm.id}` : 'reviewForms',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldRichTextArea,
	} = form;

	initEmptyForm('reviewForm', {
		action: apiUrl.value,
		method: reviewForm ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('manager.reviewForms.title'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('description', {
		label: t('manager.reviewForms.description'),
		...TEXT_EDITOR,
		value: {},
	});

	if (reviewForm) {
		setValues(reviewForm);
	}
}
