import {computed, reactive, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useRoleLevels} from './roleLevels.js';
import {useUserGroupForm} from './useUserGroupForm.js';
import {useUserGroupManagerConfig} from './useUserGroupManagerConfig.js';

export const useUserGroupManagerStore = defineComponentStore(
	'userGroupManager',
	() => {
		const extender = useExtender();
		const config = extender.addFns(useUserGroupManagerConfig());
		const {t, localize} = useLocalize();
		const {notify} = useNotify();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const {buildUserGroupForm} = useUserGroupForm();
		const {getStages} = useRoleLevels();
		const {triggerDataChange} = useDataChanged();

		const {data, fetch: fetchUserGroups} = useFetch(
			useUrl('userGroups').apiUrl,
		);
		fetchUserGroups();

		const filters = reactive({stage: '', role: ''});
		const userGroups = computed(() =>
			(data.value?.data ?? []).filter(
				({stages, role}) =>
					(!filters.stage || stages.includes(filters.stage)) &&
					(!filters.role || role === filters.role),
			),
		);

		const columns = computed(() => config.getColumns());
		const getItemActions = ({userGroup}) => config.getItemActions({userGroup});

		function addUserGroup() {
			openForm({
				id: 'userGroup',
				title: t('grid.roles.add'),
				message: t('common.changesSaved'),
				build: (form) => buildUserGroupForm(form, null),
				onSaved: fetchUserGroups,
			});
		}

		function editUserGroup({userGroup}) {
			openForm({
				id: 'userGroup',
				title: t('grid.action.editUserGroup'),
				description: localize(userGroup.name),
				message: t('common.changesSaved'),
				build: (form) => buildUserGroupForm(form, userGroup),
				onSaved: () => Promise.all([fetchUserGroups(), triggerDataChange()]),
			});
		}

		function deleteUserGroup({userGroup}) {
			confirmRequest({
				title: t('grid.action.removeUserGroup'),
				message: t('settings.roles.removeText'),
				path: `userGroups/${userGroup.id}`,
				confirmLabel: t('common.remove'),
				onDone: async () => {
					notify(
						t('grid.userGroup.removed', {
							userGroupName: localize(userGroup.name),
						}),
						'success',
					);
					await fetchUserGroups();
				},
			});
		}

		/** After a failure the box has to go back to what it was. */
		const failures = ref(0);

		async function toggleStage({userGroup, stage}) {
			const isAssigned = userGroup.stages.includes(stage);
			const stages = isAssigned
				? userGroup.stages.filter((name) => name !== stage)
				: [...userGroup.stages, stage];
			const {fetch, isSuccess} = useFetch(
				useUrl(`userGroups/${userGroup.id}`).apiUrl,
				{method: 'PATCH', body: {stages}},
			);

			// Now already: the next box may be ticked before the answer is there.
			data.value.data.find(({id}) => id === userGroup.id).stages = stages;
			await fetch();
			if (isSuccess.value) {
				const names = {
					userGroupName: localize(userGroup.name),
					stageName: getStages().find(({id}) => id === stage).name,
				};
				notify(
					isAssigned
						? t('grid.userGroup.unassignedStage', names)
						: t('grid.userGroup.assignedStage', names),
					'success',
				);
			} else {
				await fetchUserGroups();
				failures.value++;
			}
		}

		return {
			userGroups,
			filters,
			columns,
			getItemActions,
			addUserGroup,
			editUserGroup,
			deleteUserGroup,
			toggleStage,
			failures,
			extender,
		};
	},
);
