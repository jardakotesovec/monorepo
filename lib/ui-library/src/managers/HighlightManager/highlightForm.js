import {TEXT_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** The form to add a highlight of the homepage, or to edit the given one */
export function buildHighlightForm(form, highlight) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		highlight ? `highlights/${highlight.id}` : 'highlights',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addField,
		addFieldText,
		addFieldRichTextArea,
		addFieldUploadImage,
	} = form;

	initEmptyForm('highlight', {
		action: apiUrl.value,
		method: highlight ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addField('title', {
		component: 'field-rich-text',
		toolbar: 'formatgroup',
		plugins: [],
		label: t('common.title'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('description', {
		label: t('common.description'),
		...TEXT_EDITOR,
		value: {},
	});
	addFieldText('url', {
		label: t('common.url'),
		description: t('manager.highlights.url.description'),
		size: 'large',
		isRequired: true,
		value: '',
	});
	addFieldText('urlText', {
		label: t('manager.highlights.urlText'),
		description: t('manager.highlights.urlText.description'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldUploadImage('image', {label: t('manager.highlights.image')});

	if (highlight) {
		setValues(highlight);
	}
}
