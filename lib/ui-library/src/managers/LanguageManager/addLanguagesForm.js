import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {languageLabel} from './languageLabel';

/**
 * The form to choose more languages, for the site or for the submissions of a journal
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Array} options.languages - Those to choose from, `[{locale, name, nativeName}]`
 * @param {string} options.label
 * @param {string} [options.description]
 * @param {string} [options.submitLabel] - If not "Save"
 */
export function buildAddLanguagesForm(
	form,
	{languages, label, description, submitLabel},
) {
	const {t} = useLocalize();

	form.initEmptyForm('addLanguages', {
		action: useUrl('languages').apiUrl.value,
		method: 'POST',
	});
	form.addPage('default', {
		submitButton: {label: submitLabel ?? t('common.save')},
	});
	form.addGroup('default');
	form.addField('locales', {
		component: 'field-autosuggest-preset',
		selectedLabel: t('common.selectedPrefix'),
		selected: [],
		label,
		description,
		options: languages.map((language) => ({
			value: language.locale,
			label: `${languageLabel(language)} (${language.locale})`,
		})),
		isRequired: true,
		value: [],
	});
}
