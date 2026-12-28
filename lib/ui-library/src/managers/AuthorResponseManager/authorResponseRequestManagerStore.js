import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import AuthorResponseModal from './AuthorResponseModal.vue';
import {useAuthorResponseForms} from './useAuthorResponseForms';
import {useAuthorResponseRequestManagerConfig} from './useAuthorResponseRequestManagerConfig';

export const useAuthorResponseRequestManagerStore = defineComponentStore(
	'authorResponseRequestManager',
	(props) => {
		const extender = useExtender();
		const config = extender.addFns(useAuthorResponseRequestManagerConfig());
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {confirmRequest} = useConfirmedRequest();
		const {getPath, openRequestForm} = useAuthorResponseForms();

		const path = computed(() => getPath(props));
		const {data: responseData, fetch: fetchResponse} = useFetch(
			useUrl(path).apiUrl,
		);

		const {triggerDataChange} = useDataChanged();

		// The round is loaded again after each change. Without a name in it the answer is not for this user.
		watch(
			() => props.reviewRound,
			(round, before) => {
				if (round.id !== before?.id) {
					responseData.value = null;
				}
				if (round.authorResponse.submittedBy) {
					fetchResponse();
				} else {
					responseData.value = null;
				}
			},
			{immediate: true},
		);
		const response = computed(() => responseData.value?.data ?? null);

		/** Who is asked: all authors who work with the submission */
		const authors = computed(
			() => props.reviewRound.authorResponse.authors ?? [],
		);

		/** Whoever has answered stays there, also if they do not work with the submission any more. */
		const authorRows = computed(() => {
			const {submittedById: id, submittedBy: name} = response.value ?? {};
			return !id || authors.value.some((author) => author.id === id)
				? authors.value
				: [...authors.value, {id, name}];
		});

		const getContext = () => ({
			submission: props.submission,
			stage: props.stage,
			reviewRound: props.reviewRound,
			response: response.value,
		});

		function responseRequest() {
			return openRequestForm(
				{...getContext(), authors: authors.value},
				triggerDataChange,
			);
		}

		function responseView() {
			openSideModal(AuthorResponseModal, {
				submission: props.submission,
				reviewRound: props.reviewRound,
				isEditorial: true,
				onChange: triggerDataChange,
			});
		}

		function responseRevert() {
			confirmRequest({
				title: t('submission.reviewRound.authorResponse.revertDecision.title'),
				message: t(
					'submission.reviewRound.authorResponse.revertDecision.message',
				),
				path: `${path.value}/${response.value.id}/revertConfirmation`,
				method: 'POST',
				confirmLabel: t('editor.review.revertDecision'),
				onDone: triggerDataChange,
			});
		}

		function responseDelete() {
			const {id, isConfirmed, isPublicWhenConfirmed} = response.value;
			const isPublic = isConfirmed && isPublicWhenConfirmed;

			confirmRequest({
				title: isPublic
					? t(
							'submission.reviewRound.authorResponse.delete.title.publiclyVisible',
						)
					: t('submission.reviewRound.authorResponse.delete.title'),
				message: isPublic
					? t(
							'submission.reviewRound.authorResponse.delete.message.publiclyVisible',
						)
					: t('submission.reviewRound.authorResponse.delete.message'),
				path: `${path.value}/${id}`,
				confirmLabel: t('submission.reviewRound.authorResponse.delete.button'),
				onDone: triggerDataChange,
			});
		}

		return {
			response,
			authors,
			authorRows,

			columns: computed(() => config.getColumns(getContext())),
			topItems: computed(() =>
				config.getTopItems({...getContext(), authors: authors.value}),
			),
			getAuthorItemPrimaryActions: (args) =>
				config.getAuthorItemPrimaryActions({...getContext(), ...args}),
			getAuthorItemActions: (args) =>
				config.getAuthorItemActions({...getContext(), ...args}),

			responseRequest,
			responseView,
			responseRevert,
			responseDelete,

			extender,
			props,
		};
	},
);
