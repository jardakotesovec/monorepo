import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';
import {buildAnnouncementForm} from './announcementForm.js';
import {useAnnouncementManagerConfig} from './useAnnouncementManagerConfig.js';

export const useAnnouncementManagerStore = defineComponentStore(
	'announcementManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useAnnouncementManagerConfig());
		const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
			useRouteList();

		const {
			items: announcements,
			pagination,
			isLoading,
			fetch,
		} = useFetchPaginated(useUrl('announcements').apiUrl, {
			query,
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		const {data: typesData, fetch: fetchTypes} = useFetch(
			useUrl('announcementTypes').apiUrl,
		);

		let typesLoaded;
		async function fetchAnnouncements() {
			typesLoaded = fetchTypes();
			await Promise.all([fetch(), typesLoaded]);
		}
		watch([searchPhrase, currentPage], fetchAnnouncements, {immediate: true});
		useDataChanged(fetchAnnouncements);

		const types = computed(() => typesData.value?.data ?? []);
		const columns = computed(() => fns.getColumns(types.value));

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchAnnouncements();
		}

		async function openAnnouncementForm(title, announcement) {
			await typesLoaded;
			openForm({
				id: 'announcement',
				title,
				build: (form) =>
					buildAnnouncementForm(form, {announcement, types: types.value}),
				onSaved: fetchAnnouncements,
			});
		}

		function announcementAdd() {
			openAnnouncementForm(t('grid.action.addAnnouncement'));
		}

		function announcementEdit(announcement) {
			openAnnouncementForm(t('manager.announcements.edit'), announcement);
		}

		function announcementView({id}) {
			window.open(useUrl(`announcement/view/${id}`).pageUrl.value, '_blank');
		}

		function announcementDelete({id, title}) {
			confirmRequest({
				title: t('manager.announcements.deleteAnnouncement'),
				message: t('manager.announcements.confirmDelete', {
					title: escapeHtml(localize(title)),
				}),
				path: `announcements/${id}`,
				onDone: changed,
			});
		}

		return {
			announcements,
			columns,
			pagination,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			extender,
			getItemActions: (announcement) => fns.getItemActions(announcement),
			announcementAdd,
			announcementEdit,
			announcementView,
			announcementDelete,
		};
	},
);
