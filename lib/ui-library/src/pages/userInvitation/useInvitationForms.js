import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useMessageFields} from '@/composables/useMessageFields';
import {usePersonFields} from '@/composables/usePersonFields';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';

const EMAIL = 'USER_ROLE_ASSIGNMENT_INVITATION';

/** The forms within the steps of an invitation. The buttons are below the steps. */
export function useInvitationForms() {
	const {t, localize} = useLocalize();
	const {addMessageFields} = useMessageFields();
	const {initPersonForm, addNameFields} = usePersonFields();
	let templates = [];

	/** For somebody whom the journal does not know. They can change the names later. */
	function buildPersonForm(form, {email, givenName, familyName}) {
		initPersonForm(
			form,
			'userInvitationPerson',
			{},
			useSessionStore().context.primaryLocale,
		);
		form.addPage('default');
		form.addGroup('default');
		form.addFieldText('email', {
			label: t('user.email'),
			description: t('invitation.email.description'),
			inputType: 'email',
			isRequired: true,
			size: 'large',
			value: email ?? '',
		});
		addNameFields(form, {isRequired: false, size: 'large'});
		form.getField('givenName').description = t(
			'invitation.givenName.description',
		);
		form.getField('familyName').description = t(
			'invitation.familyName.description',
		);
		form.setValues({
			givenName: givenName ?? {},
			familyName: familyName ?? {},
		});
	}

	/** @returns {Promise<boolean>} whether the text to start from could be loaded */
	async function buildEmailForm(form) {
		const {data: found, fetch: fetchTemplates} = useFetch(
			useUrl('emailTemplates').apiUrl,
			{query: {email: EMAIL, perPage: 100}},
		);
		const {data: email, fetch: fetchEmail} = useFetch(
			useUrl(`emails/${EMAIL}`).apiUrl,
		);
		await Promise.all([fetchTemplates(), fetchEmail()]);
		if (!found.value || !email.value) {
			return false;
		}

		templates = found.value.data;
		form.initEmptyForm('userInvitationEmail');
		form.addPage('default');
		form.addGroup('default');
		if (templates.length > 1) {
			form.addFieldSelect('template', {
				label: t('common.emailTemplates'),
				isInert: true,
				options: templates.map(({key, name}) => ({
					value: key,
					label: localize(name),
				})),
				value: templates[0].key,
			});
		}
		addMessageFields(form, {variables: email.value.data.variables});
		applyTemplate(form, templates[0].key);
		return true;
	}

	function applyTemplate({setValues}, key) {
		const {subject, body} = templates.find((template) => template.key === key);
		setValues({subject: localize(subject), body: localize(body)});
	}

	return {buildPersonForm, buildEmailForm, applyTemplate};
}
