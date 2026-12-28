import {computed, onBeforeUnmount, shallowRef, watch} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useAnnouncer} from '@/composables/useAnnouncer';
import {useExtender} from '@/composables/useExtender';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import WorkflowPage from '@/pages/workflow/WorkflowPage.vue';
import DashboardModalFilters from './modals/DashboardModalFilters.vue';
import {nextSort, parseSort, SEARCH_VIEW} from './dashboardAddress';
import {submissionActions} from '@/pages/workflow/submissionActions';
import {useDashboardBulkDelete} from './composables/useDashboardBulkDelete';
import {useDashboardConfig} from './composables/useDashboardConfig';
import {useDashboardConfigReviewActivity} from './composables/useDashboardConfigReviewActivity';
import {useDashboardFilters} from './composables/useDashboardFilters';

const Paths = {
	editorial: 'submissions',
	reviewAssignments: 'me/reviewAssignments',
	mySubmissions: 'me/submissions',
};

const PER_PAGE = 30;

/**
 * One of the three lists of submissions. The address says what it shows, with
 * the names of the API: `?view=active&search=kelp&sort=-id&sectionIds=1&page=2`.
 * A submission opens in a panel over the list, which is in the address too:
 * `&workflowSubmissionId=12&workflowMenuKey=workflow_review_4`.
 */
export const useDashboardPageStore = defineComponentStore(
	'dashboard',
	({list}) => {
		const {t} = useLocalize();
		const {announce} = useAnnouncer();
		const {openSideModal, closeSideModal} = useModal();
		const route = useRoute();
		const router = useRouter();
		const session = useSessionStore();
		const viewsStore = useSubmissionViewsStore();
		const extender = useExtender();
		const config = extender.addFns({
			...useDashboardConfig(),
			...useDashboardConfigReviewActivity(),
		});

		/** The query of the address, as long as it is the address of this page. */
		const address = shallowRef(route.query);
		const {name: routeName} = route;
		let isOpen = true;
		watch(
			() => route.query,
			(query) => {
				if (route.name === routeName) {
					address.value = query;
				}
			},
			{flush: 'sync'},
		);

		/** Changes the address. What is undefined is taken out of it. */
		function go(changes) {
			return router.push({query: {...address.value, ...changes}});
		}

		/**
		 * Views
		 */
		const views = computed(() => viewsStore.views[list] ?? []);
		const isSearchView = computed(
			() => list === 'editorial' && address.value.view === SEARCH_VIEW,
		);
		const currentView = computed(() =>
			isSearchView.value
				? {view: SEARCH_VIEW, label: t('search.searchResults')}
				: (views.value.find(({view}) => view === address.value.view) ??
					views.value[0]),
		);

		/** Without anything to look for there are no results, so back to where the search began. */
		function goAndLeaveEmptySearch(changes) {
			const isEmpty =
				!('search' in changes ? changes.search : searchPhrase.value) &&
				Object.keys(filters.values.value).every(
					(name) => name in changes && changes[name] === undefined,
				);
			if (isSearchView.value && isEmpty) {
				return router.push({query: {view: viewsStore.lastView[list]}});
			}
			return go({...changes, page: undefined});
		}

		watch(
			currentView,
			(current) => {
				if (current && !isSearchView.value) {
					viewsStore.lastView[list] = current.view;
				}
			},
			{immediate: true},
		);

		/**
		 * Search, filters and sorting
		 */
		const searchPhrase = computed(() => address.value.search ?? '');

		function setSearchPhrase(search) {
			return goAndLeaveEmptySearch({search: search || undefined});
		}

		const filters = useDashboardFilters(address, list);

		async function openFiltersModal() {
			await filters.loadChoices();
			openSideModal(DashboardModalFilters, {
				buildForm: filters.buildForm,
				onApply: (chosen) => {
					closeSideModal(DashboardModalFilters);
					goAndLeaveEmptySearch(filters.replaceAll(chosen));
				},
			});
		}

		function removeFilter(name, value) {
			return goAndLeaveEmptySearch(filters.without(name, value));
		}

		function clearFilters() {
			return goAndLeaveEmptySearch(filters.replaceAll());
		}

		watch(
			filters.values,
			(chosen) => Object.keys(chosen).length && filters.loadChoices(),
			{immediate: true},
		);

		const sortDescriptor = computed(() => parseSort(address.value.sort));

		function applySort(column) {
			return go({sort: nextSort(address.value.sort, column), page: undefined});
		}

		const columns = computed(() => config.getColumns({list}));
		const leftControls = computed(() =>
			config.getLeftControls({list, view: currentView.value?.view}),
		);
		const rightControls = computed(() =>
			config.getRightControls({list, view: currentView.value?.view}),
		);

		/**
		 * The list
		 */
		const currentPage = computed(() => Number(address.value.page) || 1);
		const query = computed(() => ({
			view: isSearchView.value ? undefined : currentView.value?.view,
			search: searchPhrase.value || undefined,
			sort: address.value.sort || undefined,
			...filters.values.value,
		}));

		const {
			items,
			pagination,
			isLoading,
			fetch: fetchItems,
		} = useFetchPaginated(useUrl(Paths[list]).apiUrl, {
			currentPage,
			pageSize: PER_PAGE,
			query,
		});

		function setCurrentPage(page) {
			return go({page: page > 1 ? page : undefined});
		}

		// As a string, because the panel over the list changes the address, but nothing of this.
		watch(
			() =>
				currentView.value && JSON.stringify([query.value, currentPage.value]),
			async (needed) => {
				if (!needed) {
					return;
				}
				announce(t('common.loading'));
				await fetchItems();
				announce(t('common.loaded'));
			},
			{immediate: true},
		);

		viewsStore.load(list);

		/** After a change, also of the numbers in the menu. */
		async function refresh() {
			viewsStore.reload();
			await fetchItems();
		}

		const bulkDelete = useDashboardBulkDelete({
			submissions: items,
			onDeleted: refresh,
		});
		// What was chosen in another list may not be in this one.
		watch(
			() =>
				JSON.stringify([
					currentView.value?.view,
					searchPhrase.value,
					filters.values.value,
				]),
			() => bulkDelete.bulkDeleteReset(),
		);
		/** Editors get this choice only if they see everybody's drafts. */
		const canBulkDelete = computed(
			() =>
				list === 'mySubmissions' ||
				(list === 'editorial' && session.can('accessAllSubmissions')),
		);

		/**
		 * The panel with the workflow
		 */
		function openWorkflow(submissionId) {
			return go({
				workflowSubmissionId: submissionId,
				workflowMenuKey: undefined,
			});
		}

		const workflowSubmissionId = computed(
			() => Number(address.value.workflowSubmissionId) || null,
		);

		watch(
			workflowSubmissionId,
			(submissionId) => {
				// Also before another one: two of them would share one store.
				closeSideModal(WorkflowPage);
				if (!submissionId) {
					return;
				}

				openSideModal(
					WorkflowPage,
					{
						submissionId,
						list,
						title: items.value?.find(({id}) => id === submissionId)
							?.authorsShort,
					},
					{
						onClose: async () => {
							if (!isOpen) {
								return;
							}
							// Not if the panel went away because the address changed.
							if (workflowSubmissionId.value === submissionId) {
								await go({
									workflowSubmissionId: undefined,
									workflowMenuKey: undefined,
								});
							}
							await refresh();
						},
					},
				);
			},
			{immediate: true},
		);

		onBeforeUnmount(() => {
			isOpen = false;
			closeSideModal(WorkflowPage);
			closeSideModal(DashboardModalFilters);
		});

		/**
		 * Actions of the rows
		 */
		function runAction(name, {submission, ...args}) {
			if (name === 'openSubmissionWizard') {
				return router.push({path: '/submission', query: {id: submission.id}});
			}

			const action = submissionActions[name];
			if (!action) {
				return openWorkflow(submission.id);
			}
			return action(
				{
					submission,
					stage: submission.stage,
					reviewRound: submission.reviewRound,
					...args,
				},
				refresh,
			);
		}

		function openReview({submissionId, id}) {
			return router.push({
				path: `/reviewer/submission/${submissionId}`,
				query: {reviewId: id},
			});
		}

		return {
			list,
			views,
			currentView,
			columns,
			leftControls,
			rightControls,

			searchPhrase,
			setSearchPhrase,
			activeFilters: filters.active,
			openFiltersModal,
			removeFilter,
			clearFilters,
			sortDescriptor,
			applySort,

			items,
			pagination,
			isLoading,
			setCurrentPage,
			refresh,

			canBulkDelete,
			...bulkDelete,

			openWorkflow,
			openReview,
			runAction,

			getSubmissionActivity: (args) =>
				config.getSubmissionActivity({...args, list}),
			canOpenSubmission: (args) => config.canOpenSubmission({...args, list}),
			getReviewAssignmentActivity: (args) =>
				config.getReviewAssignmentActivity(args),
			getReviewAssignmentAction: (args) =>
				config.getReviewAssignmentAction(args),
			getReviewIndicatorProps: (args) => config.getReviewIndicatorProps(args),
			getReviewPopoverProps: (args) => config.getReviewPopoverProps(args),

			extender,
		};
	},
);
