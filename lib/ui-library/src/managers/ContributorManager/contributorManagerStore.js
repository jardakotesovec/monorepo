import {computed} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {buildContributorForm} from './contributorForm.js';
import ContributorPreviewModal from './ContributorPreviewModal.vue';
import {useContributorManagerConfig} from './useContributorManagerConfig.js';

/** The people and organisations who made the article, with the roles they had */
export const useContributorManagerStore = defineComponentStore(
	'contributorManager',
	(props) => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const session = useSessionStore();
		const extender = useExtender();
		const fns = extender.addFns(useContributorManagerConfig());

		const publicationPath = `submissions/${props.publication.submissionId}/publications/${props.publication.id}`;
		const path = `${publicationPath}/contributors`;
		const {
			items: contributors,
			isLoading,
			ordering,
			changed,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'contributorIds');

		const columns = computed(() =>
			fns.getColumns({
				publication: props.publication,
				isOrdering: ordering.sortingEnabled,
			}),
		);

		function openContributorForm(title, contributor) {
			openPartForm({
				id: 'contributor',
				title,
				context: {publication: props.publication, contributor},
				build: (form) =>
					buildContributorForm(form, {
						path,
						publication: props.publication,
						contributor,
					}),
			});
		}

		function contributorAdd() {
			openContributorForm(t('grid.action.addContributor'));
		}

		function contributorEdit({contributor}) {
			openContributorForm(t('grid.action.edit'), contributor);
		}

		function contributorDelete({contributor}) {
			confirmDeletePart(contributor, {
				title: t('grid.action.deleteContributor'),
				message: [
					t('grid.action.deleteContributor.confirmationMessage', {
						name: escapeHtml(contributor.name),
					}),
					contributor.hasAuthorResponse
						? t('grid.action.deleteContributor.authorResponse')
						: '',
				]
					.filter(Boolean)
					.join(' '),
				confirmLabel: t('grid.action.deleteContributor'),
			});
		}

		async function contributorSetPrimaryContact({contributor}) {
			const {fetch, isSuccess} = useFetch(useUrl(publicationPath).apiUrl, {
				method: 'PATCH',
				body: {primaryContactId: contributor.id},
			});
			await fetch();
			if (isSuccess.value) {
				await changed();
			}
		}

		function contributorOrcidRequest({contributor}) {
			confirmRequest({
				title: t('orcid.field.authorEmailModal.title'),
				message: t('orcid.field.authorEmailModal.message'),
				path: `${path}/${contributor.id}/orcid/request`,
				method: 'POST',
				modalStyle: 'primary',
				onDone: () => {
					notify(t('orcid.field.verification.requested'), 'success');
					return changed();
				},
			});
		}

		function contributorOrcidDelete({contributor}) {
			confirmRequest({
				title: t('orcid.field.deleteOrcidModal.title'),
				message: t('orcid.field.deleteOrcidModal.message'),
				path: `${path}/${contributor.id}/orcid`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					return changed();
				},
			});
		}

		function contributorPreview() {
			openSideModal(ContributorPreviewModal, {
				contributors: contributors.value,
			});
		}

		return {
			contributors,
			columns,
			isLoading,
			ordering: computed(() =>
				props.publication.can.update ? ordering : null,
			),
			extender,
			getName: ({name}) => name,
			getItemActions: (contributor) =>
				fns.getItemActions({
					contributor,
					publication: props.publication,
					features: session.journal.features,
				}),
			contributorAdd,
			contributorEdit,
			contributorDelete,
			contributorSetPrimaryContact,
			contributorOrcidRequest,
			contributorOrcidDelete,
			contributorPreview,
		};
	},
);
