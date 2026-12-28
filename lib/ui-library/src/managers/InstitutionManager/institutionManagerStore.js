import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useUrl} from '@/composables/useUrl';
import {buildInstitutionForm} from './institutionForm.js';
import {useInstitutionManagerConfig} from './useInstitutionManagerConfig.js';

/** The institutions that have a subscription, or that the statistics tell apart. */
export const useInstitutionManagerStore = defineComponentStore(
	'institutionManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useInstitutionManagerConfig());
		const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
			useRouteList();

		const {
			items: institutions,
			pagination,
			isLoading,
			fetch: fetchInstitutions,
		} = useFetchPaginated(useUrl('institutions').apiUrl, {
			query,
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		watch([searchPhrase, currentPage], fetchInstitutions, {immediate: true});

		const columns = computed(() => fns.getColumns());

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchInstitutions();
		}

		function openInstitutionForm(title, institution) {
			openForm({
				id: 'institution',
				title,
				build: (form) => buildInstitutionForm(form, institution),
				onSaved: fetchInstitutions,
			});
		}

		function institutionAdd() {
			openInstitutionForm(t('grid.action.addInstitution'));
		}

		function institutionEdit(institution) {
			openInstitutionForm(t('manager.institutions.edit'), institution);
		}

		function institutionDelete({id}) {
			confirmRequest({
				title: t('manager.institutions.deleteInstitution'),
				message: t('manager.institutions.confirmDelete'),
				path: `institutions/${id}`,
				onDone: changed,
			});
		}

		return {
			institutions,
			columns,
			pagination,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			extender,
			getItemActions: (institution) => fns.getItemActions(institution),
			institutionAdd,
			institutionEdit,
			institutionDelete,
		};
	},
);
