import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {useReviewerManagerActions} from './useReviewerManagerActions';
import {useReviewerManagerConfig} from './useReviewerManagerConfig';

/** The reviewers of a round. */
export const useReviewerManagerStore = defineComponentStore(
	'reviewerManager',
	(props) => {
		const extender = useExtender();
		const config = extender.addFns(useReviewerManagerConfig());

		const {data, isLoading, fetch} = useFetch(
			useUrl(`submissions/${props.submission.id}/reviewAssignments`).apiUrl,
			{query: computed(() => ({reviewRoundId: props.reviewRound.id}))},
		);
		const reviewAssignments = computed(() => data.value?.data ?? []);

		watch(
			() => props.reviewRound.id,
			() => fetch({clearData: true}),
			{immediate: true},
		);

		// The reviews also decide about the status of the round, which is elsewhere on the page.
		const {triggerDataChange} = useDataChanged(fetch);

		const getContext = () => ({
			submission: props.submission,
			stage: props.stage,
			reviewRound: props.reviewRound,
		});
		const withContext = (getItems) => (args) =>
			config[getItems]({...getContext(), ...args});

		/** Every action by its name, for the buttons and the menus */
		const actions = Object.fromEntries(
			Object.entries(useReviewerManagerActions()).map(([name, action]) => [
				name,
				(args) => action({...getContext(), ...args}, triggerDataChange),
			]),
		);

		return {
			reviewAssignments,
			isLoading,

			columns: computed(() => config.getColumns(getContext())),
			topItems: computed(() => config.getTopItems(getContext())),
			getCellStatusItems: withContext('getCellStatusItems'),
			getItemActions: withContext('getItemActions'),
			getItemPrimaryActions: withContext('getItemPrimaryActions'),

			...actions,

			extender,
			props,
		};
	},
);
