import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getIdentifier, roleTypes} from './contributorRoleTypes.js';

/** The form to add a contributor role, or to edit the given one. Its type cannot change. */
export function buildContributorRoleForm(form, role) {
	const {t} = useLocalize();
	const {apiUrl} = useUrl(
		role ? `contributorRoles/${role.id}` : 'contributorRoles',
	);
	const {
		setValues,
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldSelect,
	} = form;

	initEmptyForm('contributorRole', {
		action: apiUrl.value,
		method: role ? 'PATCH' : 'POST',
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldSelect('type', {
		label: t('manager.contributorRoles.identifier'),
		options: (role ? [role.type] : roleTypes).map((type) => ({
			value: type,
			label: getIdentifier(type),
		})),
		isRequired: !role,
		disabled: !!role,
		isInert: !!role,
		value: role?.type ?? roleTypes[0],
	});
	addFieldText('name', {
		label: t('manager.contributorRoles.name'),
		description: t('manager.contributorRoles.name.description'),
		isMultilingual: true,
		isRequired: true,
		value: {},
	});

	if (role) {
		setValues(role);
	}
}
