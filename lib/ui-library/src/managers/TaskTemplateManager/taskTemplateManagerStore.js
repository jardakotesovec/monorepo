import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {toPreparedContent} from '@/utils/preparedContent';
import {useApp} from '@/composables/useApp';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {buildTaskTemplateForm} from './taskTemplateForm.js';
import {useTaskTemplateManagerConfig} from './useTaskTemplateManagerConfig.js';

/** Prepared tasks and discussions, by the stage they are for */
export const useTaskTemplateManagerStore = defineComponentStore(
	'taskTemplateManager',
	() => {
		const {t} = useLocalize();
		const {getAppStages} = useApp();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useTaskTemplateManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchTemplates,
		} = useFetch(useUrl('taskTemplates').apiUrl);
		const {data: userGroups, fetch: fetchUserGroups} = useFetch(
			useUrl('userGroups').apiUrl,
		);
		const {data: variables, fetch: fetchVariables} = useFetch(
			useUrl('taskTemplates/variables').apiUrl,
		);
		fetchTemplates();
		const optionsLoaded = Promise.all([fetchUserGroups(), fetchVariables()]);

		const columns = computed(() => fns.getColumns());
		const stages = computed(() =>
			getAppStages().map((stage) => ({
				...stage,
				templates: (data.value?.data ?? []).filter(
					(template) => template.stage === stage.id,
				),
			})),
		);

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchTemplates();
		}

		async function openTaskTemplateForm({title, stage, taskTemplate}) {
			await optionsLoaded;
			openForm({
				id: 'taskTemplate',
				title,
				build: (form) =>
					buildTaskTemplateForm(form, {
						stage,
						taskTemplate,
						userGroups: (userGroups.value?.data ?? []).filter(({stages}) =>
							stages.includes(stage),
						),
						preparedContent: toPreparedContent(variables.value?.data ?? []),
					}),
				onSaved: fetchTemplates,
			});
		}

		function templateAdd(stage) {
			openTaskTemplateForm({
				title: t('taskTemplates.addInStage', {stage: stage.name}),
				stage: stage.id,
			});
		}

		function templateEdit(taskTemplate) {
			openTaskTemplateForm({
				title: t('taskTemplates.edit'),
				stage: taskTemplate.stage,
				taskTemplate,
			});
		}

		/** Whether it is added by itself when a submission reaches the stage. */
		function templateToggle({id, isAddedAutomatically, stage: stageId}) {
			const stage = getAppStages().find(({id}) => id === stageId).name;

			confirmRequest({
				title: t('taskTemplates.confirmAutoAdd'),
				message: isAddedAutomatically
					? t('taskTemplates.confirmAutoAddDisable', {stage})
					: t('taskTemplates.confirmAutoAddEnable', {stage}),
				path: `taskTemplates/${id}`,
				method: 'PATCH',
				body: {isAddedAutomatically: !isAddedAutomatically},
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function templateDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				path: `taskTemplates/${id}`,
				onDone: changed,
			});
		}

		return {
			stages,
			columns,
			isLoading,
			extender,
			getItemActions: (taskTemplate) => fns.getItemActions(taskTemplate),
			templateAdd,
			templateEdit,
			templateToggle,
			templateDelete,
		};
	},
);
