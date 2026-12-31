import {computed, ref, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDownload} from '@/composables/useDownload';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useSelectFilters} from '@/composables/useSelectFilters';
import {useUrl} from '@/composables/useUrl';
import {loadAll, loadData} from '@/utils/loadData';
import {buildSubscriptionForm} from './subscriptionForm.js';
import {useSubscriptionManagerConfig} from './useSubscriptionManagerConfig.js';

/** The subscriptions of readers, `subscriptionManager_individual`, or of institutions, `subscriptionManager_institutional` */
export const useSubscriptionManagerStore = defineComponentStore(
	'subscriptionManager',
	(props) => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {openDialog} = useModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const {download, isDownloading} = useDownload();
		const extender = useExtender();
		const fns = extender.addFns(useSubscriptionManagerConfig());
		const {
			searchPhrase,
			currentPage,
			query: searchQuery,
			setSearchPhrase,
			setCurrentPage,
		} = useRouteList();

		/** Those that this list is about */
		const subscriptionTypes = ref([]);
		async function loadTypes() {
			subscriptionTypes.value = (
				(await loadData('subscriptionTypes')) ?? []
			).filter(({isInstitutional}) => isInstitutional === props.institutional);
		}
		const typesLoaded = loadTypes();

		const {filters, filterQuery, isFiltered, setFilter} = useSelectFilters(() =>
			fns.getFilters({subscriptionTypes: subscriptionTypes.value}),
		);
		const query = computed(() => ({
			...searchQuery.value,
			...filterQuery.value,
			isInstitutional: props.institutional,
		}));

		const {
			items: subscriptions,
			pagination,
			isLoading,
			fetch: fetchSubscriptions,
		} = useFetchPaginated(useUrl('subscriptions').apiUrl, {
			query,
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		watch(
			[() => JSON.stringify(query.value), currentPage],
			fetchSubscriptions,
			{immediate: true},
		);

		const columns = computed(() => fns.getColumns(props));

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchSubscriptions();
		}

		/** What the form is not possible without */
		function explain(message) {
			openDialog({
				title: t('manager.subscriptions.create'),
				message,
				actions: [
					{
						label: t('common.ok'),
						isPrimary: true,
						callback: (close) => close(),
					},
				],
			});
		}

		async function openSubscriptionForm(title, subscription) {
			await typesLoaded;
			if (!subscriptionTypes.value.length) {
				return explain(t('manager.subscriptions.form.typeRequired'));
			}
			const institutions = props.institutional
				? await loadAll('institutions')
				: null;
			if (institutions?.length === 0) {
				return explain(t('manager.subscriptions.form.institutionRequired'));
			}

			openForm({
				id: 'subscription',
				title,
				build: (form) =>
					buildSubscriptionForm(form, {
						subscription,
						subscriptionTypes: subscriptionTypes.value,
						institutions,
					}),
				onSaved: fetchSubscriptions,
			});
		}

		function subscriptionAdd() {
			return openSubscriptionForm(t('manager.subscriptions.create'));
		}

		function subscriptionEdit(subscription) {
			return openSubscriptionForm(
				t('manager.subscriptions.edit'),
				subscription,
			);
		}

		function subscriptionRenew({id}) {
			confirmRequest({
				title: t('manager.subscriptions.renew'),
				message: t('manager.subscriptions.confirmRenew'),
				path: `subscriptions/${id}/renew`,
				method: 'POST',
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function subscriptionDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('subscriptionManager.subscription.confirmRemove'),
				path: `subscriptions/${id}`,
				onDone: changed,
			});
		}

		return {
			subscriptions,
			columns,
			filters,
			setFilter,
			isLimited: computed(() => !!searchPhrase.value || isFiltered.value),
			pagination,
			isLoading,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			isDownloading,
			exportCsv: () => download('subscriptions', {query: query.value}),
			extender,
			getItemActions: (subscription) => fns.getItemActions(subscription),
			subscriptionAdd,
			subscriptionEdit,
			subscriptionRenew,
			subscriptionDelete,
		};
	},
);
