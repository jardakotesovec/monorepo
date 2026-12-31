import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {
	getPossibleOptions,
	getPossibleStages,
	toUserGroupRequest,
	useRoleLevels,
} from './roleLevels.js';

/** The form to add or edit a role. What can be ticked depends on the permission level. */
export function useUserGroupForm() {
	const {t} = useLocalize();
	const {getLevels, getStages} = useRoleLevels();
	const session = useSessionStore();

	/**
	 * @param {Object} form - The functions of useForm()
	 * @param {Object|null} userGroup - None for a new role
	 */
	function buildUserGroupForm(form, userGroup) {
		const levels = getLevels();
		const levelsWith = (isPossible) =>
			levels.map(({role}) => role).filter(isPossible);

		form.initEmptyForm('userGroup', {
			action: useUrl(userGroup ? `userGroups/${userGroup.id}` : 'userGroups')
				.apiUrl.value,
			method: userGroup ? 'PATCH' : 'POST',
			toRequest: ({stagesOfReviewer, role, ...values}) => ({
				...toUserGroupRequest(
					{
						...values,
						stages: role === 'reviewer' ? stagesOfReviewer : values.stages,
					},
					role,
				),
				// The level of a role stays as it is.
				...(!userGroup && {role}),
			}),
		});
		form.addPage('default', {submitButton: {label: t('common.save')}});

		form.addGroup('details', {label: t('settings.roles.roleDetails')});
		form.addFieldSelect('role', {
			groupId: 'details',
			label: t('settings.roles.from'),
			isRequired: true,
			options: levels
				.filter(({role}) => !userGroup || role === userGroup.role)
				.map(({role, name}) => ({value: role, label: name})),
			value: 'manager',
		});
		form.addFieldText('name', {
			groupId: 'details',
			label: t('settings.roles.roleName'),
			isMultilingual: true,
			isRequired: true,
			value: {},
		});
		form.addFieldText('abbreviation', {
			groupId: 'details',
			label: t('settings.roles.roleAbbrev'),
			isMultilingual: true,
			size: 'small',
			value: {},
		});

		const stageField = (stages) => ({
			groupId: 'details',
			label: t('grid.roles.stageAssignment'),
			options: getStages()
				.filter(({id}) => stages.includes(id))
				.map(({id, name}) => ({value: id, label: name})),
			value: [],
		});
		form.addFieldOptions('stages', 'checkbox', {
			...stageField(getPossibleStages('manager')),
			showWhen: [
				'role',
				// Also a single one, because a role can be without it.
				levelsWith(
					(role) => role !== 'reviewer' && getPossibleStages(role).length > 0,
				),
			],
		});
		form.addFieldOptions('stagesOfReviewer', 'checkbox', {
			...stageField(getPossibleStages('reviewer')),
			showWhen: ['role', 'reviewer'],
		});

		form.addGroup('options', {label: t('settings.roles.roleOptions')});
		const addOption = (name, label, isPossible, options = {}) =>
			form.addFieldOptions(name, 'checkbox', {
				groupId: 'options',
				label: options.title ?? label,
				options: [{value: true, label}],
				...(isPossible && {
					showWhen: [
						'role',
						levelsWith((role) => getPossibleOptions(role)[name]),
					],
				}),
				value: false,
			});

		addOption(
			'permitSelfRegistration',
			t('settings.roles.permitSelfRegistration'),
			true,
		);
		addOption('recommendOnly', t('settings.roles.recommendOnly'), true, {
			title: t('userAccess.recommendOnly'),
		});
		addOption(
			'permitMetadataEdit',
			t('settings.roles.permitMetadataEdit'),
			true,
		);
		// Otherwise the journal chooses the roles on its masthead elsewhere.
		if (session.context.features.enrollmentMasthead) {
			addOption('isOnMasthead', t('settings.roles.masthead'), false);
		}
		addOption('permitSettings', t('settings.roles.permitSettings'), true);

		form.setValues(
			userGroup
				? {...userGroup, stagesOfReviewer: userGroup.stages}
				: // What most roles are allowed. The other options are for the journal to give.
					{permitMetadataEdit: true},
		);
	}

	return {buildUserGroupForm};
}
