import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {groupByStatus} from './discussions.js';
import {useDiscussionManagerActions} from './useDiscussionManagerActions.js';
import {useDiscussionManagerConfig} from './useDiscussionManagerConfig.js';

/** The tasks and discussions about a submission in one of its stages */
export const useDiscussionManagerStore = defineComponentStore(
	'discussionManager',
	(props) => {
		const extender = useExtender();
		const fns = extender.addFns(useDiscussionManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchTasks,
		} = useFetch(
			useUrl(computed(() => `submissions/${props.submission.id}/tasks`)).apiUrl,
			{query: computed(() => ({stage: props.stage}))},
		);
		watch(
			[() => props.submission.id, () => props.stage],
			() => {
				data.value = null;
				fetchTasks();
			},
			{immediate: true},
		);
		useDataChanged(() => fetchTasks());

		const groups = computed(() => groupByStatus(data.value?.data ?? []));

		const args = computed(() => ({
			submission: props.submission,
			stage: props.stage,
		}));

		const actions = useDiscussionManagerActions();

		/** Gives an action what the list knows. Plugins call their own this way too. */
		function runAction(action, {task} = {}) {
			return action({...args.value, task}, () => fetchTasks());
		}

		return {
			groups,
			isLoading,
			columns: computed(() => fns.getColumns(args.value)),
			topItems: computed(() => fns.getTopItems(args.value)),
			bottomItems: computed(() => fns.getBottomItems(args.value)),
			getItemActions: ({task}) => fns.getItemActions({...args.value, task}),

			runAction,
			...Object.fromEntries(
				Object.entries(actions).map(([name, action]) => [
					name,
					(args) => runAction(action, args),
				]),
			),

			/** For plugins */
			extender,
			props,
		};
	},
);
