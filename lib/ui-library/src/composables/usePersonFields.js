import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';

/**
 * The fields about a person: for the own profile, for accounts that an
 * administrator makes, and for people who are invited. Each function takes the
 * functions of useForm().
 */
export function usePersonFields() {
	const {t} = useLocalize();
	const {site} = useSessionStore().user;

	/**
	 * An account belongs to the site, so names are written in the languages of
	 * the site. Another one than its first can be `preferred`, if the site has it.
	 */
	function initPersonForm({initEmptyForm, form}, id, options, preferred) {
		const primaryLocale = site.locales.some(({code}) => code === preferred)
			? preferred
			: site.primaryLocale;
		const {currentLocale} = pkp.context;
		initEmptyForm(id, {
			...options,
			locales: site.locales.map(({code, name}) => ({key: code, label: name})),
		});
		form.value.primaryLocale = primaryLocale;
		form.value.visibleLocales = site.locales
			.map(({code}) => code)
			.filter((code) => [primaryLocale, currentLocale].includes(code));
	}

	function addNameFields({addFieldText}, options = {}) {
		addFieldText('givenName', {
			label: t('user.givenName'),
			isMultilingual: true,
			isRequired: true,
			value: {},
			...options,
		});
		addFieldText('familyName', {
			label: t('user.familyName'),
			isMultilingual: true,
			value: {},
			...options,
		});
	}

	function addPublicNameField({addFieldText}, options = {}) {
		addFieldText('preferredPublicName', {
			label: t('user.preferredPublicName'),
			description: t('user.preferredPublicName.description'),
			isMultilingual: true,
			value: {},
			...options,
		});
	}

	function addAffiliationField({addFieldText}, options = {}) {
		addFieldText('affiliation', {
			label: t('user.affiliation'),
			description: t('user.affiliation.description'),
			isMultilingual: true,
			size: 'large',
			value: {},
			...options,
		});
	}

	async function addCountryField({addFieldSelect}, options = {}) {
		const {data, fetch} = useFetch(useUrl('countries').apiUrl);
		await fetch();
		addFieldSelect('country', {
			label: t('common.country'),
			options: [
				{value: '', label: ''},
				...(data.value?.data ?? []).map(({code, name}) => ({
					value: code,
					label: name,
				})),
			],
			value: '',
			...options,
		});
	}

	function addAddressFields({addFieldText, addFieldTextArea}, options = {}) {
		addFieldText('phone', {
			label: t('user.phone'),
			inputType: 'tel',
			value: '',
			...options,
		});
		addFieldTextArea('mailingAddress', {
			label: t('user.mailingAddress'),
			size: 'small',
			value: '',
			...options,
		});
	}

	function addSignatureField({addFieldRichTextArea}, options = {}) {
		addFieldRichTextArea('signature', {
			label: t('user.signature'),
			isMultilingual: true,
			value: {},
			...options,
		});
	}

	function addLanguagesField({addFieldOptions}, options = {}) {
		if (site.locales.length < 2) {
			return;
		}
		addFieldOptions('locales', 'checkbox', {
			label: t('user.workingLanguages'),
			options: site.locales.map(({code, name}) => ({value: code, label: name})),
			value: [],
			...options,
		});
	}

	function addPublicFields({addFieldText, addFieldRichTextArea}, options = {}) {
		addFieldRichTextArea('biography', {
			label: t('user.biography'),
			isMultilingual: true,
			size: 'large',
			value: {},
			...options,
		});
		addFieldText('url', {
			label: t('user.url'),
			inputType: 'url',
			size: 'large',
			value: '',
			...options,
		});
	}

	function addInterestsField({addFieldControlledVocab}, options = {}) {
		addFieldControlledVocab('interests', {
			label: t('user.interests'),
			apiUrl: useUrl('reviewingInterests').apiUrl.value,
			selectedLabel: t('common.selectedPrefix'),
			separator: ',',
			value: [],
			selected: [],
			...options,
		});
	}

	return {
		initPersonForm,
		addNameFields,
		addPublicNameField,
		addAffiliationField,
		addCountryField,
		addAddressFields,
		addSignatureField,
		addLanguagesField,
		addPublicFields,
		addInterestsField,
	};
}
