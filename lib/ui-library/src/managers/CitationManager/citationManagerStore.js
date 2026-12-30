import {computed, onScopeDispose, ref} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {useSessionStore} from '@/stores/sessionStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildAddCitationsForm, buildCitationForm} from './citationForms.js';
import {findCitations, getLookupProgress} from './citations.js';
import {useCitationManagerConfig} from './useCitationManagerConfig.js';

/** The references of an article */
export const useCitationManagerStore = defineComponentStore(
	'citationManager',
	(props) => {
		const {t} = useLocalize();
		const {confirmRequest} = useConfirmedRequest();
		const {notify} = useNotify();
		const extender = useExtender();
		const fns = extender.addFns(useCitationManagerConfig());

		const path = `submissions/${props.publication.submissionId}/publications/${props.publication.id}/citations`;
		const {
			items: citations,
			isLoading,
			ordering,
			refresh,
			changed,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'citationIds');

		const columns = computed(() => fns.getColumns());

		/** Whether the journal looks references up in other services. This takes a while. */
		const {features} = useSessionStore().context;
		const lookupProgress = computed(() =>
			features.citationLookup ? getLookupProgress(citations.value) : null,
		);
		const timer = setInterval(() => {
			if (lookupProgress.value?.isFinished === false) {
				refresh();
			}
		}, 7000);
		onScopeDispose(() => clearInterval(timer));

		const searchPhrase = ref('');
		const foundCitations = computed(() =>
			findCitations(citations.value, searchPhrase.value),
		);

		/** Only what is well known has more to show than the text. */
		const expandedIds = ref([]);
		const structuredIds = computed(() =>
			features.structuredCitations
				? citations.value
						.filter(({isStructured}) => isStructured)
						.map(({id}) => id)
				: [],
		);
		const isAllExpanded = computed(() =>
			structuredIds.value.every((id) => expandedIds.value.includes(id)),
		);

		function toggle({id}) {
			expandedIds.value = expandedIds.value.includes(id)
				? expandedIds.value.filter((expandedId) => expandedId !== id)
				: [...expandedIds.value, id];
		}

		function toggleAll() {
			expandedIds.value = isAllExpanded.value ? [] : structuredIds.value;
		}

		function citationEdit({citation}) {
			openPartForm({
				id: 'citation',
				title: t('submission.citations.structured.editModal.title'),
				build: (form) =>
					buildCitationForm(form, path, citation, {
						isStructured: features.structuredCitations,
					}),
			});
		}

		function citationDelete({citation}) {
			confirmDeletePart(citation, {
				title: t('submission.citations.structured.deleteDialog.title'),
				message: t('submission.citations.structured.deleteDialog.confirm'),
			});
		}

		function citationDeleteAll() {
			confirmRequest({
				title: t('submission.citations.structured.deleteAllDialog.title'),
				message: t('submission.citations.structured.deleteAllDialog.confirm'),
				path,
				method: 'PUT',
				body: {text: ''},
				onDone: changed,
			});
		}

		function reprocess(target, question) {
			confirmRequest({
				...question,
				confirmLabel: t('admin.citation.reprocess'),
				path: `${path}/${target}`,
				method: 'POST',
				onDone: changed,
			});
		}

		function citationReprocess({citation}) {
			reprocess(`${citation.id}/reprocess`, {
				title: t('admin.citation.reprocess'),
				message: t('submission.citations.structured.reprocessDialog.title'),
				modalStyle: 'primary',
			});
		}

		function citationReprocessAll() {
			reprocess('reprocess', {
				title: t('submission.citations.structured.reprocessAllCitations.title'),
				message: t(
					'submission.citations.structured.reprocessAllCitations.confirm',
				),
			});
		}

		/** What was left out of the last text, because it is in the list already */
		const duplicates = ref([]);
		function onAdded(meta) {
			duplicates.value = meta.duplicates;
			if (!meta.duplicates.length) {
				notify(t('submission.citations.structured.addRaw.success'), 'success');
			}
			changed();
		}

		return {
			citations,
			isStructured: features.structuredCitations,
			hasLookup: features.citationLookup,
			lookupProgress,
			foundCitations,
			searchPhrase,
			columns,
			isLoading,
			// What a search hides cannot be put in order.
			ordering: computed(() =>
				props.publication.can.update && !searchPhrase.value ? ordering : null,
			),
			expandedIds,
			structuredIds,
			isAllExpanded,
			toggle,
			toggleAll,
			onAdded,
			extender,
			buildAddForm: (form) =>
				buildAddCitationsForm(form, path, duplicates.value),
			getItemActions: (citation) =>
				fns.getItemActions({
					citation,
					publication: props.publication,
					features,
				}),
			citationEdit,
			citationDelete,
			citationDeleteAll,
			citationReprocess,
			citationReprocessAll,
		};
	},
);
