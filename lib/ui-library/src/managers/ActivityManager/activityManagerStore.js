import {computed, ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import ActivityChangesModal from './ActivityChangesModal.vue';
import ActivityEmailModal from './ActivityEmailModal.vue';
import {useActivityManagerConfig} from './useActivityManagerConfig.js';

/** What happened to a submission, one of its files or one of its tasks */
export const useActivityManagerStore = defineComponentStore(
	'activityManager',
	(props) => {
		const extender = useExtender();
		const fns = extender.addFns(useActivityManagerConfig());
		const {openSideModal} = useModal();

		// The history of a file or a task comes as one page.
		const currentPage = ref(1);
		const {items, isLoading, pagination, fetch} = useFetchPaginated(
			useUrl(props.path).apiUrl,
			{currentPage, pageSize: 30},
		);
		fetch();

		function setPage(page) {
			currentPage.value = page;
			return fetch();
		}

		const activityPath = `submissions/${props.submission.id}/activity`;

		return {
			// Events and emails have ids of their own.
			entries: computed(() =>
				[
					...(currentPage.value === 1 && !isLoading.value ? props.present : []),
					...items.value,
				].map((entry) => ({
					...entry,
					key: `${entry.kind}-${entry.id}`,
				})),
			),
			isLoading,
			pagination,
			setPage,
			columns: computed(() => fns.getColumns()),
			getItemActions: (entry) => fns.getItemActions(entry),
			fileDownload: ({fileUrl}) => (window.location.href = fileUrl),
			emailView: ({id}) =>
				openSideModal(ActivityEmailModal, {
					path: `${activityPath}/emails/${id}`,
				}),
			changesView: ({id, text}) =>
				openSideModal(ActivityChangesModal, {
					path: `${activityPath}/events/${id}/changes`,
					title: text,
				}),
			/** For plugins */
			extender,
			props,
		};
	},
);
