import {computed, ref, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import ToolRunModal from './ToolRunModal.vue';
import {isFinished} from './toolRunStatuses.js';
import {usePolling} from './usePolling.js';
import {useToolRunManagerConfig} from './useToolRunManagerConfig.js';

/** What the user imported and exported with a tool lately: `toolRunManager_{name of the tool}` */
export const useToolRunManagerStore = defineComponentStore(
	'toolRunManager',
	(props) => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useToolRunManagerConfig());

		const currentPage = ref(1);
		const {
			items: runs,
			pagination,
			isLoading,
			fetch: fetchRuns,
		} = useFetchPaginated(useUrl('toolRuns').apiUrl, {
			query: {tool: props.tool.name},
			currentPage,
			pageSize: 30,
		});
		watch(currentPage, fetchRuns, {immediate: true});
		usePolling(() => runs.value.some((run) => !isFinished(run)), fetchRuns);

		const columns = computed(() => fns.getColumns(props));

		function runView(run) {
			openSideModal(ToolRunModal, {
				run,
				title: props.tool.operations.find(({name}) => name === run.operation)
					?.title,
			});
		}

		function runDownload({result}) {
			window.location.assign(result.url);
		}

		function runDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('manager.importExport.confirmDelete'),
				path: `toolRuns/${id}`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					return fetchRuns();
				},
			});
		}

		return {
			runs,
			columns,
			pagination,
			isLoading,
			setCurrentPage: (page) => (currentPage.value = page),
			extender,
			getItemActions: (run) => fns.getItemActions(run),
			runView,
			runDownload,
			runDelete,
		};
	},
);
