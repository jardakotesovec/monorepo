import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {useReviewerManagerActions} from '@/managers/ReviewerManager/useReviewerManagerActions';
import {useReviewerSuggestionManagerConfig} from './useReviewerSuggestionManagerConfig';

/** Whom the authors would like as reviewers. */
export const useReviewerSuggestionManagerStore = defineComponentStore(
	'reviewerSuggestionManager',
	(props) => {
		const extender = useExtender();
		const config = extender.addFns(useReviewerSuggestionManagerConfig());
		const {reviewerAddReviewer} = useReviewerManagerActions();

		const {data, fetch} = useFetch(
			useUrl(`submissions/${props.submission.id}/reviewerSuggestions`).apiUrl,
		);
		const {triggerDataChange} = useDataChanged(fetch);
		fetch();

		/** In a round only those that nobody has followed yet */
		const suggestions = computed(() =>
			(data.value?.data ?? []).filter(
				({outcome}) => !props.reviewRound || !outcome?.approvedAt,
			),
		);

		const getItemActions = (args) =>
			config.getItemActions({
				submission: props.submission,
				stage: props.stage,
				reviewRound: props.reviewRound,
				...args,
			});

		function reviewerSuggestionApprove({suggestion}) {
			reviewerAddReviewer(
				{
					submission: props.submission,
					reviewRound: props.reviewRound,
					suggestion,
				},
				triggerDataChange,
			);
		}

		return {
			suggestions,
			getItemActions,
			reviewerSuggestionApprove,
			extender,
			props,
		};
	},
);
