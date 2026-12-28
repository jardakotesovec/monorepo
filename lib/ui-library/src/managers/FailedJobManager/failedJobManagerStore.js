import {computed, watch} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';
import {useFailedJobManagerConfig} from './useFailedJobManagerConfig.js';

/** The jobs that were given up. An administrator starts them again or deletes them. */
export const useFailedJobManagerStore = defineComponentStore(
	'failedJobManager',
	() => {
		const {t} = useLocalize();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const router = useRouter();
		const extender = useExtender();
		const fns = extender.addFns(useFailedJobManagerConfig());
		const {currentPage, setCurrentPage} = useRouteList();

		const {
			items: jobs,
			pagination,
			isLoading,
			fetch: fetchJobs,
		} = useFetchPaginated(useUrl('failedJobs').apiUrl, {
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		watch(currentPage, () => fetchJobs(), {immediate: true});

		async function reload(message, level = 'success') {
			notify(message, level);
			await fetchJobs();
		}

		async function retry(path) {
			const {data, fetch, isSuccess} = useFetch(useUrl(path).apiUrl, {
				method: 'POST',
			});
			await fetch();
			return {isSuccess: isSuccess.value, result: data.value?.data};
		}

		async function jobRetry({id}) {
			if ((await retry(`failedJobs/${id}/retry`)).isSuccess) {
				await reload(t('admin.jobs.failed.requeued'));
			}
		}

		async function jobRetryAll() {
			const {isSuccess, result} = await retry('failedJobs/retry');
			if (!isSuccess) {
				return;
			}
			await (result.refused
				? reload(t('admin.jobs.failed.someRefused', result), 'warning')
				: reload(t('admin.jobs.failed.requeuedAll')));
		}

		function jobShow({id}) {
			return router.push({name: 'failedJobs.details', params: {jobId: id}});
		}

		function jobDelete({id, name}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('admin.jobs.failed.confirmDelete', {
					name: escapeHtml(name),
				}),
				path: `failedJobs/${id}`,
				confirmLabel: t('common.delete'),
				onDone: () => reload(t('admin.jobs.failed.deleted')),
			});
		}

		function jobDeleteAll() {
			confirmRequest({
				title: t('common.deleteAll'),
				message: t('admin.jobs.failed.confirmDeleteAll'),
				path: 'failedJobs',
				confirmLabel: t('common.deleteAll'),
				onDone: () => reload(t('admin.jobs.failed.deletedAll')),
			});
		}

		return {
			jobs,
			pagination,
			isLoading,
			setCurrentPage,
			columns: computed(() => fns.getColumns()),
			getItemActions: (job) => fns.getItemActions(job),
			extender,
			jobShow,
			jobRetry,
			jobRetryAll,
			jobDelete,
			jobDeleteAll,
		};
	},
);
