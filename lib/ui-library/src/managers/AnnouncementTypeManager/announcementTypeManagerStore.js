import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {buildAnnouncementTypeForm} from './announcementTypeForm.js';
import {useAnnouncementTypeManagerConfig} from './useAnnouncementTypeManagerConfig.js';

export const useAnnouncementTypeManagerStore = defineComponentStore(
	'announcementTypeManager',
	() => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const {triggerDataChange} = useDataChanged();
		const extender = useExtender();
		const fns = extender.addFns(useAnnouncementTypeManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchTypes,
		} = useFetch(useUrl('announcementTypes').apiUrl);
		fetchTypes();

		const announcementTypes = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		/** The list of announcements names their types. */
		function changed() {
			notify(t('common.changesSaved'), 'success');
			return Promise.all([fetchTypes(), triggerDataChange()]);
		}

		function openAnnouncementTypeForm(title, type) {
			openForm({
				id: 'announcementType',
				title,
				build: (form) => buildAnnouncementTypeForm(form, type),
				onSaved: () => Promise.all([fetchTypes(), triggerDataChange()]),
			});
		}

		function announcementTypeAdd() {
			openAnnouncementTypeForm(t('grid.action.addAnnouncementType'));
		}

		function announcementTypeEdit(type) {
			openAnnouncementTypeForm(t('manager.announcementTypes.edit'), type);
		}

		function announcementTypeDelete({id, name}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('manager.announcementTypes.confirmDeleteType', {
					name: escapeHtml(localize(name)),
				}),
				path: `announcementTypes/${id}`,
				onDone: changed,
			});
		}

		return {
			announcementTypes,
			columns,
			isLoading,
			extender,
			getItemActions: (type) => fns.getItemActions(type),
			announcementTypeAdd,
			announcementTypeEdit,
			announcementTypeDelete,
		};
	},
);
