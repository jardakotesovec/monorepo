import {useLocalize} from '@/composables/useLocalize';
import {canEditParticipant} from './participants.js';

/**
 * What the list of participants offers. Plugins change it with
 * `storeExtend('participantManager', ({store}) => store.extender.extendFn('getItemActions', …))`.
 */
export function useParticipantManagerConfig() {
	const {t} = useLocalize();

	/**
	 * @param {Object} args.can - What the user may do with the list, from the API
	 * @param {String|null} args.wornName - The name of the user as whom somebody else works
	 */
	function getTopItems({can, wornName}) {
		return [
			wornName && {
				component: 'ParticipantManagerActionButton',
				props: {
					label: t('user.logOutAs', {username: wornName}),
					action: 'participantLogOutAs',
					isWarnable: true,
				},
			},
			can.create && {
				component: 'ParticipantManagerActionButton',
				props: {label: t('common.assign'), action: 'participantAssign'},
			},
		].filter(Boolean);
	}

	function getItemActions({participant, can, currentUserId}) {
		return [
			canEditParticipant(participant) && {
				label: t('common.edit'),
				name: 'participantEdit',
				icon: 'Edit',
			},
			// A discussion with oneself would have nobody else in it.
			can.discuss &&
				participant.isActive &&
				participant.userId !== currentUserId && {
					label: t('submission.stageParticipants.notify'),
					name: 'participantNotify',
					icon: 'Email',
				},
			participant.can.impersonate && {
				label: t('grid.action.logInAs'),
				name: 'participantLoginAs',
				icon: 'LoginAs',
			},
			participant.can.delete && {
				label: t('common.remove'),
				name: 'participantRemove',
				icon: 'Cancel',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	function getItemInfoItems({participant}) {
		return [
			{component: 'ParticipantManagerItemInfoName'},
			{component: 'ParticipantManagerItemInfoRole'},
			participant.recommendOnly && {
				component: 'ParticipantManagerItemInfoRecommendOnly',
			},
		].filter(Boolean);
	}

	return {getTopItems, getItemActions, getItemInfoItems};
}
