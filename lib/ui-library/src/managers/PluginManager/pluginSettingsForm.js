import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {toFormField, toFormValues, toSettings} from './pluginFields.js';

/**
 * The form for the settings of a plugin, made from its description of them
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object} options.plugin
 * @param {Array} options.fields - From the API, with `values`
 * @param {Object} options.values
 */
export function buildPluginSettingsForm(form, {plugin, fields, values}) {
	const {t} = useLocalize();
	const {setValues, initEmptyForm, addPage, addGroup, addField} = form;

	initEmptyForm(`pluginSettings_${plugin.name}`, {
		action: useUrl(`plugins/${plugin.name}/settings`).apiUrl.value,
		method: 'PATCH',
		toRequest: (request) => toSettings(fields, request, values),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	fields.forEach((setting) => {
		const field = toFormField(setting);
		if (field) {
			// Without a choice the default counts, so nobody can choose none.
			if (
				field.component === 'field-select' &&
				!field.isRequired &&
				!setting.hasDefault
			) {
				field.options = [
					{value: '', label: t('common.none')},
					...field.options,
				];
			}
			const hint = getHint(setting);
			addField(setting.name, {
				...field,
				description: [field.description, hint].filter(Boolean).join(' '),
			});
		}
	});
	setValues(toFormValues(fields, values));

	function getHint({type, options, isSecret, hasValue}) {
		if (isSecret && hasValue) {
			return t('manager.plugins.secretIsSet');
		}
		return type === 'list' && !options.length
			? t('manager.plugins.oneValuePerLine')
			: '';
	}
}
