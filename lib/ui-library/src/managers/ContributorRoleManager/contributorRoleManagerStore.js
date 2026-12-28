import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import ContributorRoleDeleteDialogBody from './ContributorRoleDeleteDialogBody.vue';
import {getIdentifier} from './contributorRoleTypes.js';
import {buildContributorRoleForm} from './contributorRoleForm.js';
import {useContributorRoleManagerConfig} from './useContributorRoleManagerConfig.js';

export const useContributorRoleManagerStore = defineComponentStore(
	'contributorRoleManager',
	() => {
		const {t} = useLocalize();
		const {openDialog, closeDialog} = useModal();
		const {openForm} = useFormModal();
		const extender = useExtender();
		const fns = extender.addFns(useContributorRoleManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchRoles,
		} = useFetch(useUrl('contributorRoles').apiUrl);
		fetchRoles();

		const roles = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		function openContributorRoleForm(title, role) {
			openForm({
				id: 'contributorRole',
				title,
				build: (form) => buildContributorRoleForm(form, role),
				message: t('manager.contributorRoles.saved'),
				onSaved: fetchRoles,
			});
		}

		function roleAdd() {
			openContributorRoleForm(t('manager.contributorRoles.add'));
		}

		function roleEdit(role) {
			openContributorRoleForm(t('manager.contributorRoles.edit'), role);
		}

		function roleDelete(role) {
			const contributorRoleIdentifier = getIdentifier(role.type);
			const {fetch, isSuccess} = useFetch(
				useUrl(`contributorRoles/${role.id}`).apiUrl,
				{method: 'DELETE'},
			);

			openDialog({
				title: t('manager.contributorRoles.alert.delete.confirmationTitle', {
					contributorRoleIdentifier,
				}),
				bodyComponent: ContributorRoleDeleteDialogBody,
				bodyProps: {
					contributorRoleIdentifier,
					onCancel: closeDialog,
					onConfirm: async () => {
						await fetch();
						if (!isSuccess.value) {
							return; // the reason has replaced this dialog
						}
						openDialog({
							title: t('manager.contributorRoles.alert.deleted'),
							message: t('manager.contributorRoles.alert.deleted.description', {
								contributorRoleIdentifier,
							}),
							actions: [
								{
									label: t('manager.contributorRoles.backToRoles'),
									callback: (close) => close(),
								},
							],
							modalStyle: 'primary',
						});
						await fetchRoles();
					},
				},
				modalStyle: 'negative',
			});
		}

		return {
			roles,
			columns,
			isLoading,
			extender,
			getItemActions: (role) => fns.getItemActions(role),
			roleAdd,
			roleEdit,
			roleDelete,
		};
	},
);
