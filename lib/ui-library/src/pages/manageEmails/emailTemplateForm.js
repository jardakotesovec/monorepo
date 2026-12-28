import {TEXT_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {
	collectRoleLimit,
	useRoleLimitFields,
} from '@/composables/useRoleLimitFields';
import {useUrl} from '@/composables/useUrl';

/**
 * The form to add a template to an email, or to edit the given one
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object} options.email
 * @param {Object} [options.template]
 * @param {Array} options.userGroups - Of the journal
 * @param {Array} options.preparedContent - The placeholders of the text
 */
export function buildEmailTemplateForm(
	form,
	{email, template, userGroups, preparedContent},
) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		template ? `emailTemplates/${template.key}` : 'emailTemplates',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldPreparedContent,
	} = form;

	initEmptyForm('emailTemplate', {
		action: apiUrl.value,
		method: template ? 'PATCH' : 'POST',
		toRequest: (values) => ({
			...(email.allowsAdditionalTemplates ? collectRoleLimit(values) : values),
			...(!template && {alternateTo: email.key}),
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});

	addGroup('default');
	addFieldText('name', {
		groupId: 'default',
		label: t('common.name'),
		description: t('manager.emailTemplate.name.description'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldText('subject', {
		groupId: 'default',
		label: t('email.subject'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldPreparedContent('body', {
		groupId: 'default',
		label: t('email.body'),
		size: 'large',
		...TEXT_EDITOR,
		preparedContent,
		isMultilingual: true,
		isRequired: true,
		value: {},
	});

	// Who can choose the text, so only when there is something to choose from.
	if (email.allowsAdditionalTemplates) {
		useRoleLimitFields().addRoleLimitFields(form, {
			groupId: 'default',
			userGroups,
			template,
		});
	}

	if (template) {
		setValues({...template, userGroupIds: template.userGroupIds ?? []});
	}
}
