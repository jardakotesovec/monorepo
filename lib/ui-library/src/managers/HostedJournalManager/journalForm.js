import {watch} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import {t} from '@/utils/i18n';
import {getJournalApiUrl} from './journalUrls.js';

/**
 * What an administrator says about a journal. Builds the form to create one, or
 * to edit the given one.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} site - From the session: its languages can be used by journals
 * @param {Object} [journal] - From the API
 */
export async function buildJournalForm(form, site, journal) {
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

	initEmptyForm('journal', {
		action: getJournalApiUrl(journal?.path),
		method: journal ? 'PATCH' : 'POST',
		locales: getFormLocales(site, journal),
		toRequest: toJournalRequest,
	});
	if (journal) {
		form.form.value.primaryLocale = journal.primaryLocale;
		form.form.value.visibleLocales = [journal.primaryLocale];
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
	addFieldText('abbreviation', {
		label: t('manager.setup.journalAbbreviation'),
		isMultilingual: true,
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
	if (!journal && site.locales.length > 1) {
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
		// What is required has to be there in the main language of the journal.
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
			{value: true, label: t('admin.journals.enableJournalInstructions')},
		],
		value: false,
	});

	if (journal) {
		setValues(journal);
	}
}

/** The languages in which the texts of the journal are written, as useForm() takes them. */
export function getFormLocales(site, journal) {
	const names = new Map(site.locales.map(({code, name}) => [code, name]));

	return (journal?.formLocales ?? [...names.keys()]).map((code) => ({
		key: code,
		label: names.get(code) ?? code,
	}));
}

/** Nothing chosen is no country. */
export function toJournalRequest({country, ...values}) {
	return {...values, country: country || null};
}
