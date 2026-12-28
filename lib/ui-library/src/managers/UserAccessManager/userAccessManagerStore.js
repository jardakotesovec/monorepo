import {computed, watch} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useAnnouncer} from '@/composables/useAnnouncer';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteList} from '@/composables/useRouteList';
import {useSelectFilters} from '@/composables/useSelectFilters';
import {useUrl} from '@/composables/useUrl';
import {useUserAccessManagerActions} from './useUserAccessManagerActions.js';
import {useUserAccessManagerConfig} from './useUserAccessManagerConfig.js';

export const useUserAccessManagerStore = defineComponentStore(
	'userAccessManager',
	() => {
		const extender = useExtender();
		const config = extender.addFns(useUserAccessManagerConfig());
		const {t} = useLocalize();
		const {announce} = useAnnouncer();
		const router = useRouter();

		const {
			searchPhrase,
			currentPage,
			query: searchQuery,
			setSearchPhrase,
			setCurrentPage,
		} = useRouteList();
		const {filters, filterQuery, setFilter} = useSelectFilters(() =>
			config.getFilters(),
		);
		const query = computed(() => ({
			...searchQuery.value,
			...filterQuery.value,
		}));

		const {
			data,
			items: users,
			pagination,
			isLoading,
			fetch: fetchUsers,
		} = useFetchPaginated(useUrl('users').apiUrl, {
			currentPage,
			setCurrentPage,
			pageSize: 25,
			query,
		});

		watch(
			[currentPage, () => JSON.stringify(query.value)],
			async () => {
				announce(t('common.loading'));
				await fetchUsers();
				announce(t('common.loaded'));
			},
			{immediate: true},
		);

		useDataChanged(fetchUsers);

		const columns = computed(() => config.getColumns());
		const topItems = computed(() =>
			config.getTopItems({can: data.value?.meta.can ?? {}}),
		);
		const getItemActions = ({user}) => config.getItemActions({user});

		/** The roles of the user are on a page of their own. */
		function editUser({user}) {
			router.push({name: 'settings.access.user', params: {userId: user.id}});
		}

		return {
			users,
			pagination,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			filters,
			setFilter,
			fetchUsers,

			columns,
			topItems,
			getItemActions,

			editUser,
			...useUserAccessManagerActions(fetchUsers),

			extender,
		};
	},
);
