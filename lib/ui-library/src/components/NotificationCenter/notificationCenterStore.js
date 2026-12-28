import {computed, ref, watch} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useAnnouncer} from '@/composables/useAnnouncer';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useNotificationStore} from '@/stores/notificationStore';
import {findEditorialPath} from './findEditorialPath.js';

/** What happened, for the signed-in user. Of all journals, newest first. */
export const useNotificationCenterStore = defineComponentStore(
	'notificationCenter',
	({closeModal}) => {
		const extender = useExtender();
		const {t} = useLocalize();
		const {announce} = useAnnouncer();
		const router = useRouter();
		const notificationStore = useNotificationStore();

		const currentPage = ref(1);
		const {
			items: notifications,
			pagination,
			fetch,
		} = useFetchPaginated(useUrl('me/notifications').apiUrl, {
			currentPage,
			pageSize: 25,
		});

		async function load() {
			await fetch();
			selectedIds.value = [];
			if (currentPage.value > 1 && !notifications.value.length) {
				currentPage.value = Math.max(1, pagination.value.pageCount);
			}
		}

		function setCurrentPage(page) {
			currentPage.value = page;
		}

		watch(
			currentPage,
			async () => {
				announce(t('common.loading'));
				await load();
				announce(t('common.loaded'));
			},
			{immediate: true},
		);

		const selectedIds = ref([]);
		const areAllSelected = computed(
			() =>
				notifications.value.length > 0 &&
				selectedIds.value.length === notifications.value.length,
		);

		function toggleAll() {
			selectedIds.value = areAllSelected.value
				? []
				: notifications.value.map(({id}) => id);
		}

		const {getBulkActions} = extender.addFns({
			getBulkActions: () => [
				{name: 'markNew', label: t('grid.action.markNew')},
				{name: 'markRead', label: t('grid.action.markRead')},
				{
					name: 'deleteSelected',
					label: t('common.delete'),
					isWarnable: true,
				},
			],
		});
		const bulkActions = computed(() => getBulkActions());
		const isBusy = ref(false);

		async function mark(ids, isRead) {
			const {data, fetch: send} = useFetch(useUrl('me/notifications').apiUrl, {
				method: 'PATCH',
				body: {ids, isRead},
			});
			await send();
			if (data.value) {
				notificationStore.setUnread(data.value.data.unread);
			}
		}

		async function change(request) {
			isBusy.value = true;
			await request();
			await load();
			isBusy.value = false;
		}

		const markNew = () => change(() => mark(selectedIds.value, false));
		const markRead = () => change(() => mark(selectedIds.value, true));
		const deleteSelected = () =>
			change(async () => {
				await Promise.all(
					selectedIds.value.map((id) =>
						useFetch(useUrl(`me/notifications/${id}`).apiUrl, {
							method: 'DELETE',
						}).fetch(),
					),
				);
				await notificationStore.refresh();
			});

		/** Marks it as read and goes to what it is about. */
		async function open(notification, event) {
			// In another tab: the link does it.
			if (event.metaKey || event.ctrlKey || event.shiftKey) {
				return;
			}
			event.preventDefault();

			if (!notification.isRead) {
				await mark([notification.id], true);
				notification.isRead = true;
			}
			if (!notification.url) {
				return;
			}

			const path = findEditorialPath(
				notification.url,
				pkp.context.pageBaseUrl,
				router,
			);
			if (path) {
				closeModal();
				router.push(path);
			} else {
				window.location.assign(notification.url);
			}
		}

		return {
			notifications,
			pagination,
			setCurrentPage,
			selectedIds,
			areAllSelected,
			toggleAll,
			bulkActions,
			isBusy,
			markNew,
			markRead,
			deleteSelected,
			open,
			extender,
		};
	},
);
