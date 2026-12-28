import {computed, ref, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useRouteList} from '@/composables/useRouteList';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {loadAll} from '@/utils/loadData';
import {buildIssueForm} from './issueForm.js';
import IssueModal from './IssueModal.vue';
import {buildPublishIssueForm} from './publishIssueForm.js';
import {useIssueManagerConfig} from './useIssueManagerConfig.js';

/** The issues that are online, `issueManager_back`, or those that are planned, `issueManager_future` */
export const useIssueManagerStore = defineComponentStore(
	'issueManager',
	(props) => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {openSideModal} = useModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const submissionViews = useSubmissionViewsStore();
		const extender = useExtender();
		const fns = extender.addFns(useIssueManagerConfig());
		const {searchPhrase, currentPage, query, setSearchPhrase, setCurrentPage} =
			useRouteList();

		const isPublished = props.isPublished ? 1 : 0;
		const {
			data,
			items: issues,
			pagination,
			isLoading,
			fetch: fetchIssues,
		} = useFetchPaginated(useUrl('issues').apiUrl, {
			query: computed(() => ({...query.value, isPublished})),
			currentPage,
			setCurrentPage,
			pageSize: 30,
		});
		watch([searchPhrase, currentPage], fetchIssues, {immediate: true});

		const columns = computed(() => fns.getColumns(props));

		// The order is that of all issues, not only of those on the page.

		const allIssues = ref(null);
		const ordering = useSavedOrdering({
			items: computed(() => allIssues.value ?? issues.value),
			apiUrl: useUrl('issues/order').apiUrl,
			name: 'issueIds',
			onSaved: fetchIssues,
		});
		const {startSorting} = ordering;
		ordering.startSorting = async () => {
			allIssues.value = await loadAll('issues', {isPublished});
			if (allIssues.value) {
				startSorting();
			}
		};
		watch(
			() => ordering.sortingEnabled,
			(isSorting) => isSorting || (allIssues.value = null),
		);

		async function issueResetOrder() {
			const {fetch} = useFetch(useUrl('issues/order').apiUrl, {
				method: 'DELETE',
			});
			await fetch();
			await fetchIssues();
		}

		/** Also counts the submissions in the menu again, which are published with their issue. */
		function refresh() {
			submissionViews.reload();
			return fetchIssues();
		}

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return refresh();
		}

		function issueAdd() {
			openForm({
				id: 'issue',
				title: t('grid.action.addIssue'),
				build: (form) => buildIssueForm(form),
				onSaved: fetchIssues,
			});
		}

		function issueEdit(issue) {
			openSideModal(IssueModal, {issue, onChanged: refresh});
		}

		function issueView({id, urlPath}) {
			window.open(
				useUrl(`issue/view/${urlPath ?? id}`).pageUrl.value,
				'_blank',
				'noopener',
			);
		}

		function issuePublish(issue) {
			openForm({
				id: 'publishIssue',
				title: `${t('grid.action.publish')}: ${issue.identification}`,
				description: t('editor.issues.confirmPublish'),
				message: t('editor.issues.issuePublished'),
				build: (form) => buildPublishIssueForm(form, issue),
				onSaved: refresh,
			});
		}

		function issueUnpublish({id}) {
			confirmRequest({
				title: t('editor.issues.unpublishIssue'),
				message: t('editor.issues.confirmUnpublish'),
				path: `issues/${id}/unpublish`,
				method: 'POST',
				onDone: changed,
			});
		}

		function issueMakeCurrent({id}) {
			confirmRequest({
				title: t('editor.issues.currentIssue'),
				message: t('editor.issues.confirmSetCurrentIssue'),
				path: `issues/${id}/makeCurrent`,
				method: 'POST',
				modalStyle: 'primary',
				onDone: changed,
			});
		}

		function issueDelete({id}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('editor.issues.confirmIssueDelete'),
				path: `issues/${id}`,
				onDone: changed,
			});
		}

		return {
			issues,
			columns,
			pagination: computed(() =>
				ordering.sortingEnabled ? null : pagination.value,
			),
			isLoading,
			hasCustomOrder: computed(() => !!data.value?.meta?.hasCustomOrder),
			ordering: props.isPublished ? ordering : null,
			searchPhrase,
			setSearchPhrase,
			setCurrentPage,
			extender,
			getItemActions: (issue) => fns.getItemActions(issue),
			issueAdd,
			issueEdit,
			issueView,
			issuePublish,
			issueUnpublish,
			issueMakeCurrent,
			issueDelete,
			issueResetOrder,
		};
	},
);
