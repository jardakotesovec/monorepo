import {usePersonFields} from '@/composables/usePersonFields';
import {useSessionStore} from '@/stores/sessionStore';
import {loadData} from '@/utils/loadData.js';
import {escapeHtml} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {toFormLocales} from '@/utils/languages';
import {sendForm} from '@/utils/sendForm.js';

const isPerson = ['type', ['person']];
const isOrganization = ['type', ['organization']];
const isNamed = ['type', ['person', 'organization']];

/** What is only asked about some types of contributors. The others lose it when they are saved. */
const typesOfFields = {
	givenName: ['person'],
	familyName: ['person'],
	preferredPublicName: ['person'],
	organizationName: ['organization'],
	ror: ['organization'],
	url: ['person', 'organization'],
	competingInterests: ['person', 'organization'],
	biography: ['person', 'organization'],
	affiliations: ['person', 'organization'],
};

/** The form to add a contributor to a version, or to edit the given one */
export async function buildContributorForm(
	form,
	{path, publication, contributor},
) {
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldOptions,
		addFieldRichTextArea,
		addFieldHtml,
		addField,
		setHiddenValue,
		setValues,
	} = form;
	const {addCountryField} = usePersonFields();
	const {types, roles, creditRoles, creditDegrees, requiresCompetingInterests} =
		await loadData('contributorOptions');

	const typeLabels = {
		person: t('submission.submit.contributorType.person'),
		organization: t('submission.submit.contributorType.organization'),
		anonymous: t('submission.submit.contributorType.anonymous'),
	};
	const degreeLabels = {
		lead: t('submission.submit.creditRoles.degrees.lead'),
		equal: t('submission.submit.creditRoles.degrees.equal'),
		supporting: t('submission.submit.creditRoles.degrees.supporting'),
	};

	initEmptyForm('contributor', {
		locales: toFormLocales(publication.languages),
		customSubmit: submit,
	});
	Object.assign(form.form.value, {
		primaryLocale: publication.locale,
		visibleLocales: [publication.locale],
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldOptions('type', 'radio', {
		label: t('submission.submit.contributorType.title'),
		description: t('submission.submit.contributorType.description'),
		options: types.map((type) => ({value: type, label: typeLabels[type]})),
		isRequired: true,
		value: 'person',
	});
	addFieldText('givenName', {
		label: t('user.givenName'),
		showWhen: isPerson,
		isMultilingual: true,
		isRequired: isPerson,
		value: {},
	});
	addFieldText('familyName', {
		label: t('user.familyName'),
		showWhen: isPerson,
		isMultilingual: true,
		value: {},
	});
	addFieldText('preferredPublicName', {
		label: t('user.preferredPublicName'),
		description: t('user.preferredPublicName.description'),
		showWhen: isPerson,
		isMultilingual: true,
		value: {},
	});
	addFieldText('organizationName', {
		label: t('submission.submit.contributor.organizationName'),
		showWhen: isOrganization,
		isMultilingual: true,
		isRequired: isOrganization,
		value: {},
	});
	addFieldText('email', {
		label: t('user.email'),
		isRequired: isPerson,
		value: '',
	});
	// The country of who submits comes from the account, which may have none.
	await addCountryField(form, {
		isRequired: !contributor || contributor.country ? isNamed : false,
	});
	addFieldText('ror', {
		label: t('submission.submit.contributor.rorId'),
		description: t('submission.submit.contributor.rorId.description'),
		showWhen: isOrganization,
		size: 'large',
		value: '',
	});
	addFieldText('url', {
		label: t('user.url'),
		showWhen: isNamed,
		size: 'large',
		value: '',
	});
	if (contributor?.orcid && useSessionStore().context.features.orcid) {
		addFieldHtml('orcid', {
			label: t('user.orcid'),
			description: `<a href="${escapeHtml(contributor.orcid)}" target="_blank" rel="noopener">${escapeHtml(contributor.orcid)}</a>${
				contributor.isOrcidVerified
					? ''
					: `<br>${t('orcid.field.unverified.shouldRequest')}`
			}`,
			showWhen: isPerson,
			isInert: true,
		});
	}
	if (requiresCompetingInterests) {
		addFieldRichTextArea('competingInterests', {
			label: t('author.competingInterests'),
			description: t('author.competingInterests.description'),
			showWhen: isNamed,
			isMultilingual: true,
			isRequired: isNamed,
			value: {},
		});
	}
	addFieldRichTextArea('biography', {
		label: t('user.biography'),
		showWhen: isNamed,
		isMultilingual: true,
		value: {},
	});
	addField('affiliations', {
		component: 'field-affiliations',
		showWhen: isNamed,
		value: [],
	});

	const roleIds = contributor?.roles.map(({id}) => id) ?? [];
	if (roles.length > 1) {
		addFieldOptions('roleIds', 'checkbox', {
			label: t('submission.submit.contributorRoles.label'),
			options: roles.map(({id, name}) => ({value: id, label: localize(name)})),
			isRequired: true,
			value: roleIds,
		});
	} else {
		setHiddenValue(
			'roleIds',
			roles.map(({id}) => id),
		);
	}
	addField('creditRoles', {
		component: 'field-credit-roles',
		options: {
			roles: creditRoles.map(({id, name}) => ({value: id, label: name})),
			degrees: [
				{value: null, label: ''},
				...creditDegrees.map((degree) => ({
					value: degree,
					label: degreeLabels[degree],
				})),
			],
		},
		value: [],
	});
	addFieldOptions('includeInBrowse', 'checkbox', {
		label: t('submission.submit.includeInBrowse.title'),
		options: [{value: true, label: t('submission.submit.includeInBrowse')}],
		value: true,
	});

	if (contributor) {
		setValues(toValues(contributor, publication.locale));
	}

	function submit(values) {
		return sendForm(
			contributor ? `${path}/${contributor.id}` : path,
			contributor ? 'PATCH' : 'POST',
			toRequest(values),
		);
	}
}

/** From a contributor of the API to the values of the form */
function toValues(contributor, locale) {
	return {
		...contributor,
		affiliations: contributor.affiliations.map(({ror, name, displayName}) => ({
			ror,
			name: ror ? {[locale]: displayName} : {[locale]: '', ...name},
		})),
		creditRoles: contributor.creditRoles.map(({creditRoleId, degree}) => ({
			role: creditRoleId,
			degree,
		})),
	};
}

/** From the values of the form to what the API takes */
export function toRequest(values) {
	return Object.fromEntries(
		Object.entries(values).map(([name, value]) => {
			const types = typesOfFields[name];
			if (types && !types.includes(values.type)) {
				return [name, name === 'affiliations' ? [] : null];
			}
			if (name === 'affiliations') {
				// The registry knows the name.
				return [name, value.map(({ror, name}) => (ror ? {ror} : {name}))];
			}
			if (name === 'creditRoles') {
				return [
					name,
					value.map(({role, degree}) => ({
						creditRoleId: role,
						degree: degree || null,
					})),
				];
			}
			return [name, value];
		}),
	);
}
