import {computed, ref, watch} from 'vue';
import {app} from '@/app/app.js';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDownload} from '@/composables/useDownload';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useRouteList} from '@/composables/useRouteList';
import {useSubmissionFilters} from '@/composables/useSubmissionFilters.js';
import {useUrl} from '@/composables/useUrl';
import {escapeHtml} from '@/utils/html';
import DoiStatusesModal from './DoiStatusesModal.vue';
import {asSubmitted, toItem} from './doiItems.js';
import {useDoiManagerConfig} from './useDoiManagerConfig.js';

/** The DOIs of submissions, `doiManager_submissions`, or of what belongs to none, such as `doiManager_issues` */
export const useDoiManagerStore = defineComponentStore(
	'doiManager',
	(props) => {
		const {t} = useLocalize();
		const {openDialog, openSideModal} = useModal();
		const {notify} = useNotify();
		const {download} = useDownload();
		const extender = useExtender();
		const fns = extender.addFns(useDoiManagerConfig());
		const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
			useRouteList();
		const {getValues, setFilters} = useRouteFilters();

		const {of, idsParam, settings} = props;
		const filters = computed(() => fns.getFilters({of}));
		const activeFilter = computed(() => getValues('filter')[0] ?? null);
		const furtherFilters = useSubmissionFilters(
			of === 'submissions' ? app.doiFilters : {},
		);

		const {
			items: rawItems,
			pagination,
			isLoading,
			fetch: loadItems,
		} = useFetchPaginated(useUrl(`dois/${of}`).apiUrl, {
			query: computed(() => ({
				...query.value,
				...(activeFilter.value && {filter: activeFilter.value}),
				...furtherFilters.query,
			})),
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		/** The server sends them one after the other, the list would still have the old status. */
		const isAllSent = ref(false);
		const items = computed(() =>
			rawItems.value
				.map((raw) => toItem(of, raw))
				.map((item) =>
					isAllSent.value
						? asSubmitted(item, settings.registrationAgency)
						: item,
				),
		);
		async function fetchItems() {
			await loadItems();
			isAllSent.value = false;
		}

		const selectedIds = ref([]);
		const expandedIds = ref([]);
		watch(
			[
				searchPhrase,
				currentPage,
				activeFilter,
				() => JSON.stringify(furtherFilters.query),
			],
			() => {
				selectedIds.value = [];
				expandedIds.value = [];
				return fetchItems();
			},
			{immediate: true},
		);

		// What can be done with all that is chosen

		const allIds = computed(() => items.value.map(({id}) => id));
		const isAll = (ids) =>
			allIds.value.length > 0 && ids.length === allIds.value.length;
		const isAllSelected = computed(() => isAll(selectedIds.value));
		const isAllExpanded = computed(() => isAll(expandedIds.value));

		function selectAll(value) {
			selectedIds.value = value ? allIds.value : [];
		}
		function expandAll(value) {
			expandedIds.value = value ? allIds.value : [];
		}

		const agency = escapeHtml(settings.registrationAgency?.title);
		const toBody = (ids) => ({[idsParam]: ids});

		function ask({title, message, run}) {
			openDialog({
				title,
				message,
				modalStyle: 'primary',
				actions: [
					{
						label: title,
						isPrimary: true,
						callback: async (close) => {
							const next = await run();
							close();
							next?.();
						},
					},
					{label: t('common.cancel'), callback: (close) => close()},
				],
			});
		}

		/** @param {string} path - The last part of the address in the API */
		function askToChange({path, ids, title, message, success}) {
			const {fetch, data, isSuccess} = useFetch(useUrl(`dois/${path}`).apiUrl, {
				method: 'POST',
				body: toBody(ids),
			});
			ask({
				title,
				message,
				run: async () => {
					await fetch();
					if (!isSuccess.value) {
						return null;
					}
					const {processed, failed} = data.value.data;
					if (processed.length) {
						notify(success, 'success');
						selectedIds.value = [];
						await fetchItems();
					}
					return () => failed.length && showFailures(failed);
				},
			});
		}

		/** Some could not be changed. The others have been. */
		function showFailures(failed) {
			const lines = failed.map(({id, message}) => {
				const title =
					items.value.find((item) => item.id === id)?.title ?? `${id}`;
				return `<li><strong>${escapeHtml(title)}</strong><br>${escapeHtml(message)}</li>`;
			});
			openDialog({
				title: t('manager.dois.update.failedCreation'),
				message: `<p>${t('manager.dois.update.partialFailure')}</p><ul>${lines.join('')}</ul>`,
				modalStyle: 'negative',
				actions: [{label: t('common.ok'), callback: (close) => close()}],
			});
		}

		function doisAssign(ids) {
			askToChange({
				path: 'assign',
				ids,
				title: t('manager.dois.actions.assign.label'),
				message: t('manager.dois.actions.assign.prompt', {count: ids.length}),
				success: t('manager.dois.notification.assignDoisSuccess'),
			});
		}

		function doisMarkRegistered(ids) {
			askToChange({
				path: 'markRegistered',
				ids,
				title: t('manager.dois.actions.markRegistered.label'),
				message: t('manager.dois.actions.markRegistered.prompt', {
					count: ids.length,
				}),
				success: t('manager.dois.notification.markRegisteredSuccess'),
			});
		}

		function doisMarkUnregistered(ids) {
			askToChange({
				path: 'markUnregistered',
				ids,
				title: t('manager.dois.actions.markUnregistered.label'),
				message: t('manager.dois.actions.markUnregistered.prompt', {
					count: ids.length,
				}),
				success: t('manager.dois.notification.markUnregisteredSuccess'),
			});
		}

		function doisMarkStale(ids) {
			askToChange({
				path: 'markStale',
				ids,
				title: t('manager.dois.actions.markStale.label'),
				message: t('manager.dois.actions.markStale.prompt', {
					count: ids.length,
				}),
				success: t('manager.dois.notification.markStaleSuccess'),
			});
		}

		function doisDeposit(ids) {
			askToChange({
				path: 'deposit',
				ids,
				title: t('manager.dois.actions.deposit.label'),
				message: t('manager.dois.actions.deposit.prompt', {
					count: ids.length,
					registrationAgency: agency,
				}),
				success: t('manager.dois.notification.depositQueuedSuccess'),
			});
		}

		function doisExport(ids) {
			ask({
				title: t('manager.dois.actions.export.label'),
				message: t('manager.dois.actions.export.prompt', {
					count: ids.length,
					registrationAgency: agency,
				}),
				run: async () => {
					const isDone = await download('dois/export', {
						method: 'POST',
						body: toBody(ids),
						accept: '*/*',
					});
					if (isDone) {
						notify(t('manager.dois.notification.exportSuccess'), 'success');
						selectedIds.value = [];
					}
				},
			});
		}

		function depositAll() {
			const {fetch, isSuccess} = useFetch(useUrl('dois/depositAll').apiUrl, {
				method: 'POST',
			});
			ask({
				title: t('manager.dois.actions.depositAll.label'),
				message: t('manager.dois.actions.depositAll.prompt', {
					registrationAgency: agency,
				}),
				run: async () => {
					await fetch();
					if (isSuccess.value) {
						notify(
							t('manager.dois.notification.depositQueuedSuccess'),
							'success',
						);
						isAllSent.value = true;
					}
				},
			});
		}

		return {
			settings,
			items,
			pagination,
			isLoading,
			reload: fetchItems,
			filters,
			activeFilter,
			setFilter: (filter) => setFilters({filter: filter ?? undefined}),
			furtherFilters: computed(() => furtherFilters.filters),
			furtherQuery: computed(() => furtherFilters.query),
			setFurtherFilter: (param, ids) => setFilters({[param]: ids}),
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			openStatusesModal: () =>
				openSideModal(DoiStatusesModal, {filters: filters.value}),
			selectedIds,
			expandedIds,
			isAllSelected,
			isAllExpanded,
			selectAll,
			expandAll,
			bulkActions: computed(() => fns.getBulkActions({of, settings})),
			extender,
			depositAll,
			doisAssign,
			doisMarkRegistered,
			doisMarkUnregistered,
			doisMarkStale,
			doisDeposit,
			doisExport,
		};
	},
);
