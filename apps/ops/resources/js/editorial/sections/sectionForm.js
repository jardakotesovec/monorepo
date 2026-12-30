import {collectEditors, useEditorFields} from '@/composables/useEditorFields';
import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {loadData} from '@/utils/loadData.js';

/** What can be ticked. In the API each is a property of its own. */
const Switches = ['isInactive', 'abstractsNotRequired', 'isEditorRestricted'];

export const toSectionRequest = ({switches, ...values}) => ({
	...collectEditors(values),
	...Object.fromEntries(
		Switches.map((name) => [name, switches.includes(name)]),
	),
});

/** The form to add a section, or to edit the given one */
export async function buildSectionForm(form, {section}) {
	const editors = await loadData('assignableEditors');

	form.initEmptyForm('section', {
		action: useUrl(section ? `sections/${section.id}` : 'sections').apiUrl
			.value,
		method: section ? 'PATCH' : 'POST',
		toRequest: toSectionRequest,
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');

	form.addFieldText('title', {
		label: t('section.title'),
		isMultilingual: true,
		isRequired: true,
		size: 'large',
		value: {},
	});
	form.addFieldText('abbreviation', {
		label: t('section.abbreviation'),
		isMultilingual: true,
		isRequired: true,
		size: 'small',
		value: {},
	});
	form.addFieldText('path', {
		label: t('context.path'),
		description: t('section.pathDescription'),
		isRequired: true,
		value: '',
	});
	form.addFieldRichTextArea('description', {
		label: t('section.description'),
		isMultilingual: true,
		value: {},
	});
	form.addFieldRichTextArea('policy', {
		label: t('manager.sections.policy'),
		isMultilingual: true,
		value: {},
	});
	form.addFieldText('abstractWordCount', {
		label: t('manager.sections.wordCount'),
		description: t('manager.sections.wordCountInstructions'),
		inputType: 'number',
		size: 'small',
		value: null,
	});
	form.addFieldOptions('switches', 'checkbox', {
		label: t('submission.sectionOptions'),
		options: [
			{
				value: 'isInactive',
				label: t('manager.sections.form.deactivateSection'),
			},
			{
				value: 'abstractsNotRequired',
				label: t('manager.sections.abstractsNotRequired'),
			},
			{
				value: 'isEditorRestricted',
				label: t('manager.sections.editorRestriction'),
			},
		],
		value: Switches.filter((name) => section?.[name]),
	});
	useEditorFields().addEditorFields(form, {
		assignableEditors: editors ?? [],
		editors: section?.editors ?? [],
		label: t('manager.sections.form.assignEditors'),
		description: t('manager.sections.form.assignEditors.description'),
	});

	if (section) {
		form.setValues(section);
	}
}
