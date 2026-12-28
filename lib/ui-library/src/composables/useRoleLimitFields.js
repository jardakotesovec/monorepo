import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';

/** The fields for which roles can use a template: all, or those chosen. */
export function useRoleLimitFields() {
	const {t, localize} = useLocalize();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object} options
	 * @param {string} options.groupId
	 * @param {Array} options.userGroups - Those to choose from
	 * @param {Object} [options.template] - `userGroupIds` is null if all can use it
	 * @param {boolean} [options.isRequired] - Whether at least one role has to be chosen
	 */
	function addRoleLimitFields(
		{addFieldOptions},
		{groupId, userGroups, template, isRequired = false},
	) {
		addFieldOptions('isRestricted', 'radio', {
			groupId,
			label: t('admin.workflow.email.userGroup.assign.unrestricted'),
			description: t(
				'admin.workflow.email.userGroup.unrestricted.template.note',
			),
			options: [
				{
					value: false,
					label: t('admin.workflow.email.userGroup.assign.unrestricted'),
				},
				{value: true, label: t('admin.workflow.email.userGroup.limitAccess')},
			],
			value: !!template?.userGroupIds,
		});
		addFieldOptions('userGroupIds', 'checkbox', {
			groupId,
			label: t('admin.workflow.email.userGroup.limitAccess'),
			description: t(
				'admin.workflow.email.userGroup.limitAccess.template.note',
			),
			options: userGroups.map(({id, name}) => ({
				value: id,
				label: escapeHtml(localize(name)),
			})),
			isRequired,
			showWhen: ['isRestricted', true],
			value: [],
		});
	}

	return {addRoleLimitFields};
}

/** Turns the values of the fields into what the API wants: null for all roles. */
export function collectRoleLimit({isRestricted, userGroupIds, ...values}) {
	return {...values, userGroupIds: isRestricted ? userGroupIds : null};
}
