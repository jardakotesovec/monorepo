import {computed, watch} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {sortParticipants} from './participants.js';
import {useParticipantManagerActions} from './useParticipantManagerActions.js';
import {useParticipantManagerConfig} from './useParticipantManagerConfig.js';

/** Who works on a submission in one of its stages */
export const useParticipantManagerStore = defineComponentStore(
	'participantManager',
	(props) => {
		const extender = useExtender();
		const fns = extender.addFns(useParticipantManagerConfig());
		const session = useSessionStore();

		const path = computed(
			() => `submissions/${props.submission.id}/participants`,
		);
		const {
			data,
			isLoading,
			fetch: fetchParticipants,
		} = useFetch(useUrl(path).apiUrl);
		watch(
			path,
			() => {
				data.value = null;
				fetchParticipants();
			},
			{immediate: true},
		);
		const {triggerDataChange} = useDataChanged(() => fetchParticipants());

		const participants = computed(() =>
			sortParticipants(
				(data.value?.data ?? []).filter(({stages}) =>
					stages.includes(props.stage),
				),
			),
		);

		const args = computed(() => ({
			submission: props.submission,
			stage: props.stage,
			can: data.value?.meta.can ?? {},
			currentUserId: session.user.id,
			wornName: session.user.impersonator ? session.user.name : null,
		}));
		const topItems = computed(() => fns.getTopItems(args.value));

		const actions = useParticipantManagerActions();

		/** Gives an action what the list knows. Plugins call their own this way too. */
		function runAction(action, {participant} = {}) {
			return action(
				{submission: props.submission, stage: props.stage, participant},
				triggerDataChange,
			);
		}

		return {
			participants,
			isLoading,
			topItems,
			getItemActions: ({participant}) =>
				fns.getItemActions({...args.value, participant}),
			getItemInfoItems: ({participant}) =>
				fns.getItemInfoItems({...args.value, participant}),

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
