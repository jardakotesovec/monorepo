import {useUrl} from '@/composables/useUrl';
import {hasText} from '@/utils/html';
import {localize, t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm.js';
import {getTitleEditor} from '@/pages/workflow/publication/publicationFields.js';
import {addLocaleField, addSectionField} from './wizardForms.js';

/**
 * What has to be known before a draft can be made. Where there is only one
 * possibility nothing is asked.
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options - `submissionOptions` of the API
 * @param {number|null} wantedSectionId - The section the author comes from
 */
export function buildStartForm(form, options, wantedSectionId = null) {
	const {
		introduction,
		submissionChecklist,
		asksForPrivacyConsent,
		defaultLocale,
		locales,
		sections,
		userGroups,
	} = options;

	form.initEmptyForm('submissionStart', {
		customSubmit: async ({title, ...values}) => {
			const locale = values.locale ?? defaultLocale;
			const {data, validationError} = await sendForm('submissions', 'POST', {
				...withoutEmpty(values),
				title: {[locale]: title},
			});
			// The title is asked for once, in the language that was chosen.
			return {data, validationError: withoutLanguage(validationError, 'title')};
		},
	});
	form.addPage('default', {
		submitButton: {label: t('submission.wizard.start')},
	});
	form.addGroup('default');

	if (hasText(localize(introduction))) {
		form.addFieldHtml('introduction', {
			label: t('submission.wizard.beforeStart'),
			description: localize(introduction),
			isInert: true,
		});
	}
	addLocaleField(form, locales);
	form.addField('title', {
		...getTitleEditor(),
		label: t('common.title'),
		isRequired: true,
		value: '',
	});
	addSectionField(form, sections, {
		present: sections.find(({id}) => id === wantedSectionId)?.id,
	});
	if (hasText(localize(submissionChecklist))) {
		addConsentField(form, 'submissionRequirements', {
			label: t('submission.submit.submissionChecklist'),
			description: localize(submissionChecklist),
			consent: t('submission.submit.submissionChecklistConfirm'),
		});
	}
	addUserGroupField(form, userGroups);
	if (asksForPrivacyConsent) {
		addConsentField(form, 'privacyConsent', {
			label: t('submission.wizard.privacyConsent'),
			consent: t('user.register.form.privacyConsent', {
				privacyUrl: useUrl('about/privacy').pageUrl.value,
			}),
		});
	}
}

function addConsentField({addFieldOptions}, name, {consent, ...options}) {
	addFieldOptions(name, 'checkbox', {
		...options,
		options: [{value: true, label: consent}],
		isRequired: true,
		value: false,
	});
}

/** Editors can submit for somebody else, or as authors. */
function addUserGroupField({addFieldOptions}, userGroups) {
	if (userGroups.length < 2) {
		return;
	}
	addFieldOptions('userGroupId', 'radio', {
		label: t('submission.submit.availableUserGroups'),
		description: [
			t('submission.submit.availableUserGroupsDescription'),
			userGroups.some(({role}) => role === 'manager') &&
				t('submission.submit.managerUserGroupsDescription'),
		]
			.filter(Boolean)
			.join(' '),
		options: userGroups.map(({id, name}) => ({
			value: id,
			label: localize(name),
		})),
		isRequired: true,
		value: userGroups[0].id,
	});
}

const withoutEmpty = (values) =>
	Object.fromEntries(
		Object.entries(values).filter(
			([, value]) => value !== null && value !== '',
		),
	);

/** `title.en` becomes `title`. */
function withoutLanguage(problem, name) {
	return (
		problem && {
			...problem,
			errors: Object.fromEntries(
				Object.entries(problem.errors ?? {}).map(([key, messages]) => [
					key.startsWith(`${name}.`) ? name : key,
					messages,
				]),
			),
		}
	);
}
