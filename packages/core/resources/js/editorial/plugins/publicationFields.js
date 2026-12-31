import {defineAsyncComponent, h, markRaw} from 'vue';
import {shouldShowField} from '@/components/Form/formHelpers.js';
import {useForm} from '@/composables/useForm';
import {getLanguageName} from '@/utils/languages';
import {t} from '@/utils/i18n';

/** A box of the workflow page with fields of a plugin that are saved with the version */
export function makeFieldsBox(name, addFields) {
	const PublicationForm = defineAsyncComponent(
		() => import('@/pages/workflow/publication/PublicationForm.vue'),
	);

	async function build(form, context) {
		const {initPublicationForm} = await import(
			'@/pages/workflow/publication/publicationForms.js'
		);
		initPublicationForm(form, name, context.publication);
		form.addGroup('default');
		return addFields(form, context);
	}

	const box = (props) => h(PublicationForm, {...props, id: name, build});
	box.props = ['submission', 'publication'];
	return markRaw(box);
}

/** The same fields in the wizard, see useSubmissionWizardConfig.js */
export function makeWizardSection(name, addFields) {
	async function build(form, context) {
		const {initWizardForm} = await import('@/pages/submission/wizardForms.js');
		initWizardForm(form, name, context.publication);
		return addFields(form, context);
	}

	return {id: name, target: 'publication', build};
}

/**
 * What the author reads again: a panel for each language, those without languages in the
 * first one. `review` has functions for fields whose value does not speak for itself, and
 * null for those that are left out.
 */
export function makeReviewPanels(name, label, addFields, context, review = {}) {
	const form = useForm();
	form.initEmptyForm(name);
	form.addPage('default');
	form.addGroup('default');
	addFields(form, context);

	const {fields, groups} = form.form.value;
	const {languages, locale} = context.publication;

	return languages
		.map((language) => ({
			language,
			names: fields
				.filter((field) => field.isMultilingual || language === locale)
				.filter(
					(field) =>
						!field.isInert &&
						review[field.name] !== null &&
						shouldShowField(field, fields, groups),
				)
				.map((field) => ({...field, review: review[field.name]})),
		}))
		.filter(({names}) => names.length)
		.map(({language, names}) => ({
			id: `${name}-${language}`,
			title:
				languages.length > 1
					? t('common.withParenthesis', {
							item: label,
							inParenthesis: getLanguageName(language),
						})
					: label,
			component: 'WizardReviewValues',
			props: {names, language},
			properties: names.map((field) => field.name),
		}));
}
