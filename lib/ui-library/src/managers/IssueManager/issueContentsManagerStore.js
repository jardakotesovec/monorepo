import {computed, ref} from 'vue';
import {useRouter} from 'vue-router';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {moveArticle, moveSection, toOrder} from './issueContents.js';
import {useIssueContentsManagerConfig} from './useIssueContentsManagerConfig.js';

/** The table of contents of an issue: its articles by section, in the order in which readers see them */
export const useIssueContentsManagerStore = defineComponentStore(
	'issueContentsManager',
	(props) => {
		const {t} = useLocalize();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const router = useRouter();
		const extender = useExtender();
		const fns = extender.addFns(useIssueContentsManagerConfig());

		const issuePath = `issues/${props.issue.id}`;
		const path = `${issuePath}/contents`;
		const {
			data,
			isLoading,
			fetch: fetchContents,
		} = useFetch(useUrl(path).apiUrl);
		fetchContents();

		const contents = computed(() => data.value?.data);
		const can = computed(() => contents.value?.can ?? {});
		const columns = computed(() => fns.getColumns({can: can.value}));

		async function changed() {
			notify(t('common.changesSaved'), 'success');
			await fetchContents();
			props.onChanged();
		}

		// A copy is ordered, and saved as a whole.

		const orderedSections = ref(null);
		const sections = computed(
			() => orderedSections.value ?? contents.value?.sections ?? [],
		);
		const isOrdering = computed(() => orderedSections.value !== null);
		const canOrder = computed(
			() =>
				can.value.update &&
				sections.value.flatMap(({articles}) => articles).length > 1,
		);

		function startOrdering() {
			orderedSections.value = sections.value;
		}
		function cancelOrdering() {
			orderedSections.value = null;
		}
		const {
			fetch: sendOrder,
			isSuccess: isOrderSaved,
			isLoading: isSavingOrder,
		} = useFetch(useUrl(path).apiUrl, {
			method: 'PUT',
			body: computed(() => toOrder(sections.value)),
		});
		async function saveOrder() {
			await sendOrder();
			// Also after an error: an article may have left the issue.
			await (isOrderSaved.value ? changed() : fetchContents());
			orderedSections.value = null;
		}

		const {fetch: sendReset} = useFetch(useUrl(`${path}/sectionOrder`).apiUrl, {
			method: 'DELETE',
		});
		async function resetSections() {
			await sendReset();
			await fetchContents();
		}

		function articleOpen({submissionId}) {
			window.location.href = router.resolve({
				name: 'dashboard.editorial',
				query: {workflowSubmissionId: submissionId},
			}).href;
		}

		function articleRemove({submissionId}) {
			confirmRequest({
				title: t('grid.action.removeArticle'),
				message: t('editor.article.remove.confirm'),
				path: `${issuePath}/articles/${submissionId}`,
				onDone: changed,
			});
		}

		async function articleToggleAccess({submissionId, access}) {
			const {fetch, isSuccess} = useFetch(
				useUrl(`${issuePath}/articles/${submissionId}`).apiUrl,
				{
					method: 'PATCH',
					body: {access: access === 'open' ? 'asIssue' : 'open'},
				},
			);
			await fetch();
			if (isSuccess.value) {
				await changed();
			}
		}

		return {
			sections,
			columns,
			can,
			isLoading,
			hasCustomSectionOrder: computed(
				() => !!contents.value?.hasCustomSectionOrder,
			),
			isOrdering,
			canOrder,
			isSavingOrder,
			startOrdering,
			cancelOrdering,
			saveOrder,
			resetSections,
			moveSection: (sectionId, step) =>
				(orderedSections.value = moveSection(sections.value, sectionId, step)),
			moveArticle: (submissionId, step) =>
				(orderedSections.value = moveArticle(
					sections.value,
					submissionId,
					step,
				)),
			extender,
			getItemActions: (article) =>
				fns.getItemActions({article, can: can.value}),
			articleOpen,
			articleRemove,
			articleToggleAccess,
		};
	},
);
