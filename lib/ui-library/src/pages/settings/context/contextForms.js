import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {FULL_EDITOR} from '@/components/Form/editors';

export async function addMastheadFields({
	addGroup,
	addFieldText,
	addFieldSelect,
	addFieldRichTextArea,
}) {
	const {data: countries, fetch} = useFetch(useUrl('countries').apiUrl);
	await fetch();

	addGroup('identity', {label: t('manager.setup.identity')});
	addFieldText('name', {
		groupId: 'identity',
		label: t('manager.setup.contextTitle'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
	});
	addFieldText('acronym', {
		groupId: 'identity',
		label: t('manager.setup.contextInitials'),
		size: 'small',
		isMultilingual: true,
		isRequired: true,
	});
	addFieldText('abbreviation', {
		groupId: 'identity',
		label: t('manager.setup.journalAbbreviation'),
		isMultilingual: true,
	});

	addGroup('publishing', {
		label: t('manager.setup.publishing'),
		description: t('manager.setup.publishingDescription'),
	});
	addFieldSelect('country', {
		groupId: 'publishing',
		label: t('common.country'),
		description: t('manager.setup.selectCountry'),
		options: (countries.value?.data ?? []).map(({code, name}) => ({
			value: code,
			label: name,
		})),
		isRequired: true,
	});
	addFieldText('publisherInstitution', {
		groupId: 'publishing',
		label: t('manager.setup.publisher'),
	});
	addFieldText('publisherUrl', {
		groupId: 'publishing',
		label: t('common.url'),
	});
	addFieldText('onlineIssn', {
		groupId: 'publishing',
		label: t('manager.setup.onlineIssn'),
		size: 'small',
	});
	addFieldText('printIssn', {
		groupId: 'publishing',
		label: t('manager.setup.printIssn'),
		size: 'small',
	});

	addGroup('editorialHistory', {label: t('common.editorialMasthead')});
	addFieldRichTextArea('editorialHistory', {
		...FULL_EDITOR,
		groupId: 'editorialHistory',
		label: t('common.editorialHistory'),
		description: t(
			'manager.setup.editorialMasthead.editorialHistory.description',
		),
	});

	addGroup('description', {label: t('common.description')});
	addFieldRichTextArea('description', {
		groupId: 'description',
		label: t('manager.setup.contextSummary'),
		description: t('manager.setup.contextSummary.description'),
		isMultilingual: true,
	});
	addFieldRichTextArea('about', {
		...FULL_EDITOR,
		groupId: 'description',
		label: t('manager.setup.contextAbout'),
		description: t('manager.setup.contextAbout.description'),
	});
}

export function addContactFields({addGroup, addFieldText, addFieldTextArea}) {
	const principal = {groupId: 'principal'};
	addGroup('principal', {
		label: t('manager.setup.principalContact'),
		description: t('manager.setup.principalContactDescription'),
	});
	addFieldText('contactName', {
		...principal,
		label: t('common.name'),
		isRequired: true,
	});
	addFieldText('contactEmail', {
		...principal,
		label: t('user.email'),
		isRequired: true,
	});
	addFieldText('contactPhone', {...principal, label: t('user.phone')});
	addFieldText('contactAffiliation', {
		...principal,
		label: t('user.affiliation'),
		isMultilingual: true,
	});
	addFieldTextArea('mailingAddress', {
		...principal,
		label: t('common.mailingAddress'),
		size: 'small',
	});

	const technical = {groupId: 'technical'};
	addGroup('technical', {
		label: t('manager.setup.technicalSupportContact'),
		description: t('manager.setup.technicalSupportContactDescription'),
	});
	addFieldText('supportName', {
		...technical,
		label: t('common.name'),
	});
	addFieldText('supportEmail', {
		...technical,
		label: t('user.email'),
	});
	addFieldText('supportPhone', {...technical, label: t('user.phone')});
}
