import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDate} from '@/composables/useDate';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';

/** What waits in the queue. It runs by itself, so there is nothing to do here but look. */
export const useJobManagerStore = defineComponentStore('jobManager', () => {
	const {t} = useLocalize();
	const {formatShortDateTime} = useDate();
	const extender = useExtender();
	const fns = extender.addFns({getColumns});
	const {currentPage, setCurrentPage} = useRouteList();

	const {
		data,
		items: jobs,
		pagination,
		isLoading,
		fetch,
	} = useFetchPaginated(useUrl('jobs').apiUrl, {currentPage, pageSize: 30});
	watch(currentPage, () => fetch(), {immediate: true});

	function getColumns() {
		const column = (header, getText) => ({header, props: {getText}});

		return [
			column(t('admin.jobs.list.displayName'), ({name}) => name),
			column(t('admin.jobs.list.id'), ({id}) => id),
			column(t('admin.jobs.list.queue'), ({queue}) => queue),
			column(t('common.status'), ({isRunning}) =>
				isRunning ? t('admin.jobs.running') : t('admin.jobs.waiting'),
			),
			column(t('admin.jobs.list.attempts'), ({attempts}) => attempts),
			column(t('admin.jobs.list.createdAt'), ({createdAt}) =>
				formatShortDateTime(createdAt),
			),
		];
	}

	return {
		jobs,
		pagination,
		isQueueReadable: computed(() => data.value?.meta.isQueueReadable ?? true),
		columns: computed(() => fns.getColumns()),
		isLoading,
		fetch,
		setCurrentPage,
		extender,
	};
});
