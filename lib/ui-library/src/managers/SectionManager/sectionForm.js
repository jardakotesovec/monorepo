import {collectEditors, useEditorFields} from '@/composables/useEditorFields';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {fromOptions, toOptions} from './sectionOptions.js';

/**
 * The form to add or edit a section
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object|undefined} options.section - The section to edit; none adds a new one
 * @param {Array} options.assignableEditors - From the API, `assignableEditors`
 * @param {Array} options.reviewForms - From the API, `reviewForms`
 */
export function buildSectionForm(
	form,
	{section, assignableEditors, reviewForms},
) {
	const {t, localize} = useLocalize();
	const {apiUrl} = useUrl(section ? `sections/${section.id}` : 'sections');
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldRichTextArea,
		addFieldSelect,
		addFieldOptions,
	} = form;

	initEmptyForm('section', {
		action: apiUrl.value,
		method: section ? 'PATCH' : 'POST',
		toRequest: (values) => fromOptions(collectEditors(values)),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('title', {
		label: t('section.title'),
		isMultilingual: true,
		isRequired: true,
		size: 'large',
		value: {},
	});
	addFieldText('abbreviation', {
		label: t('section.abbreviation'),
		description: t('section.abbreviation.example'),
		isMultilingual: true,
		isRequired: true,
		size: 'small',
		value: {},
	});
	addFieldRichTextArea('policy', {
		label: t('manager.sections.policy'),
		isMultilingual: true,
		value: {},
	});
	addFieldText('abstractWordCount', {
		label: t('manager.sections.wordCount'),
		description: t('manager.sections.wordCountInstructions'),
		inputType: 'number',
		size: 'small',
		value: null,
	});

	const choices = reviewForms.filter(
		({id, isActive}) => isActive || id === section?.reviewFormId,
	);
	if (choices.length) {
		addFieldSelect('reviewFormId', {
			label: t('submission.reviewForm'),
			options: [
				{value: null, label: t('manager.reviewForms.noneChosen')},
				...choices.map(({id, title}) => ({value: id, label: localize(title)})),
			],
			value: null,
		});
	}

	addFieldOptions('options', 'checkbox', {
		label: t('submission.sectionOptions'),
		options: [
			{
				value: 'isInactive',
				label: t('manager.sections.form.deactivateSection'),
			},
			{value: 'isNotReviewed', label: t('manager.sections.submissionReview')},
			{
				value: 'abstractsNotRequired',
				label: t('manager.sections.abstractsNotRequired'),
			},
			{
				value: 'isEditorRestricted',
				label: t('manager.sections.editorRestriction'),
			},
			{value: 'hideTitle', label: t('manager.sections.hideTocTitle')},
			{value: 'hideAuthor', label: t('manager.sections.hideTocAuthor')},
		],
		value: section ? toOptions(section) : [],
	});
	addFieldText('identifyType', {
		label: t('manager.sections.identifyType'),
		description: t('manager.sections.identifyTypeExamples'),
		isMultilingual: true,
		value: {},
	});

	useEditorFields().addEditorFields(form, {
		assignableEditors,
		editors: section?.editors ?? [],
		label: t('manager.sections.form.assignEditors'),
		description: t('manager.sections.form.assignEditors.description'),
	});

	if (section) {
		setValues(section);
	}
}
