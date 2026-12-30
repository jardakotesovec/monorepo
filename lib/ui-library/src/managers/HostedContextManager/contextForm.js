import {watch} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';
import {getContextApiUrl} from './contextUrls.js';

/**
 * What an administrator says about a context. Builds the form to create one, or
 * to edit the given one.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} site - From the session: its languages can be used by contexts
 * @param {Object} [context] - From the API
 */
export async function buildContextForm(form, site, context) {
	const {data: countries, fetch} = useFetch(useUrl('countries').apiUrl);
	await fetch();

	const {
		initEmptyForm,
		setValues,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
		addFieldOptions,
		addFieldRichTextArea,
	} = form;

	initEmptyForm('context', {
		action: getContextApiUrl(context?.path),
		method: context ? 'PATCH' : 'POST',
		locales: getFormLocales(site, context),
		toRequest: toContextRequest,
	});
	if (context) {
		form.form.value.primaryLocale = context.primaryLocale;
		form.form.value.visibleLocales = [context.primaryLocale];
	}
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('name', {
		label: t('manager.setup.contextTitle'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldText('acronym', {
		label: t('manager.setup.contextInitials'),
		size: 'small',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldText('contactName', {
		label: `${t('manager.setup.principalContact')} ${t('common.name')}`,
		isRequired: true,
		value: '',
	});
	addFieldText('contactEmail', {
		label: `${t('manager.setup.principalContact')} ${t('user.email')}`,
		isRequired: true,
		value: '',
	});
	addFieldSelect('country', {
		label: t('common.country'),
		description: t('manager.setup.selectCountry'),
		isRequired: true,
		options: (countries.value?.data ?? []).map(({code, name}) => ({
			value: code,
			label: name,
		})),
		value: '',
	});
	addFieldRichTextArea('description', {
		label: t('admin.contexts.contextDescription'),
		isMultilingual: true,
		value: {},
	});
	addFieldText('path', {
		label: t('context.path'),
		prefix: `${pkp.site.baseUrl}/`,
		size: 'large',
		isRequired: true,
		value: '',
	});
	if (!context && site.locales.length > 1) {
		const options = site.locales.map(({code, name}) => ({
			value: code,
			label: escapeHtml(name),
		}));
		addFieldOptions('locales', 'checkbox', {
			label: t('common.languages'),
			options,
			isRequired: true,
			value: [],
		});
		addFieldOptions('primaryLocale', 'radio', {
			label: t('locale.primary'),
			options,
			isRequired: true,
			value: '',
		});
		// What is required has to be there in the main language of the context.
		watch(
			() => form.getField('primaryLocale')?.value,
			(locale) => {
				if (locale) {
					form.form.value.primaryLocale = locale;
					form.form.value.visibleLocales = [locale];
				}
			},
		);
	}
	addFieldOptions('isEnabled', 'checkbox', {
		label: t('common.enable'),
		options: [
			{value: true, label: t('admin.contexts.enableContextInstructions')},
		],
		value: false,
	});

	if (context) {
		setValues(context);
	}
}

/** The languages in which the texts of the context are written, as useForm() takes them. */
export function getFormLocales(site, context) {
	const names = new Map(site.locales.map(({code, name}) => [code, name]));

	return (context?.formLocales ?? [...names.keys()]).map((code) => ({
		key: code,
		label: names.get(code) ?? code,
	}));
}

/** Nothing chosen is no country. */
export function toContextRequest({country, ...values}) {
	return {...values, country: country || null};
}
