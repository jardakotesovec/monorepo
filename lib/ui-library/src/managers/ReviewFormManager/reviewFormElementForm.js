import {markRaw, watch} from 'vue';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import ReviewFormOptionsField from './ReviewFormOptionsField.vue';
import {toOptions, toTextsByLocale} from './reviewFormOptions.js';

const TYPES_WITH_OPTIONS = ['checkboxes', 'radioButtons', 'dropdown'];

/** The form to add a question to a review form, or to edit the given one */
export function buildReviewFormElementForm(form, {reviewFormId, element}) {
	const {t} = useLocalize();
	const path = `reviewForms/${reviewFormId}/elements`;
	const {apiUrl} = useUrl(element ? `${path}/${element.id}` : path);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldRichTextArea,
		addFieldSelect,
		addFieldOptions,
		addField,
	} = form;

	initEmptyForm('reviewFormElement', {
		action: apiUrl.value,
		method: element ? 'PATCH' : 'POST',
		toRequest: ({options, ...values}) => ({
			...values,
			...(TYPES_WITH_OPTIONS.includes(values.type) && {
				options: toOptions(options),
			}),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldRichTextArea('question', {
		...TEXT_EDITOR,
		label: t('manager.reviewFormElements.question'),
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('description', {
		...TEXT_EDITOR,
		label: t('manager.reviewFormElements.description'),
		value: {},
	});
	addFieldOptions('isRequired', 'checkbox', {
		label: t('common.required'),
		options: [{value: true, label: t('manager.reviewFormElements.required')}],
		value: false,
	});
	addFieldOptions('isForAuthor', 'checkbox', {
		label: t('manager.reviewFormElements.viewable'),
		options: [{value: true, label: t('manager.reviewFormElements.included')}],
		value: true,
	});
	addFieldSelect('type', {
		label: t('manager.reviewFormElements.elementType'),
		options: [
			{
				value: 'smallText',
				label: t('manager.reviewFormElements.smalltextfield'),
			},
			{value: 'text', label: t('manager.reviewFormElements.textfield')},
			{value: 'textarea', label: t('manager.reviewFormElements.textarea')},
			{value: 'checkboxes', label: t('manager.reviewFormElements.checkboxes')},
			{
				value: 'radioButtons',
				label: t('manager.reviewFormElements.radiobuttons'),
			},
			{value: 'dropdown', label: t('manager.reviewFormElements.dropdownbox')},
		],
		isRequired: true,
		value: null,
	});
	addField('options', {
		component: markRaw(ReviewFormOptionsField),
		label: t('manager.reviewFormElements.possibleResponse'),
		isMultilingual: true,
		isRequired: true,
		showWhen: ['type', TYPES_WITH_OPTIONS],
		value: {},
	});

	const locales = form.form.value.supportedFormLocales.map(({key}) => key);
	setValues({
		...element,
		options: toTextsByLocale(element?.options ?? [], locales),
	});

	const typeField = form.getField('type');
	watch(
		() => typeField.value,
		(type) => {
			typeField.description =
				element?.options?.length && !TYPES_WITH_OPTIONS.includes(type)
					? t('manager.reviewFormElements.optionsWillBeDeleted')
					: '';
		},
	);
}
