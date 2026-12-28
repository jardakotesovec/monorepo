import {
	getSubmissionFileSources,
	useAttachments,
} from '@/components/FileAttacher/useAttachments';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFormModal} from '@/composables/useFormModal';
import {useImpersonation} from '@/composables/useImpersonation';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {
	buildAssignForm,
	buildEditForm,
	buildNotifyForm,
} from './participantForms.js';
import {getDashboardPath} from './participants.js';
import {useFetch} from '@/composables/useFetch';

/**
 * What can be done with those who work on a submission. All functions get
 * `submission` and `stage`, those for one of them `participant`, and a function
 * that is called when something has changed.
 */
export function useParticipantManagerActions() {
	const {t} = useLocalize();
	const {openForm} = useFormModal();
	const {confirmRequest} = useConfirmedRequest();
	const {notify} = useNotify();
	const session = useSessionStore();
	const {stopImpersonation} = useImpersonation();

	/** Only the editorial team can send files of the submission. */
	function createAttachments({submission, canAttachSubmissionFiles}) {
		return useAttachments(
			getSubmissionFileSources(submission, canAttachSubmissionFiles),
		);
	}

	async function participantAssign({submission, stage}, onDone) {
		const path = `submissions/${submission.id}/participants`;
		const {data, fetch} = useFetch(useUrl(path).apiUrl);
		await fetch();
		if (!data.value?.meta.can.create) {
			return;
		}
		const {meta} = data.value;

		openForm({
			id: 'participantAssign',
			title: t('editor.submission.addStageParticipant'),
			message: t('notification.addedStageParticipant'),
			build: (form) =>
				buildAssignForm(form, {
					submission,
					stage,
					action: useUrl(path).apiUrl.value,
					meta,
					attachments: createAttachments({
						submission,
						canAttachSubmissionFiles: true,
					}),
				}),
			onSaved: onDone,
		});
	}

	function participantEdit({submission, participant}, onDone) {
		openForm({
			id: 'participantEdit',
			title: t('editor.submission.editStageParticipant'),
			message: t('notification.editStageParticipant'),
			build: (form) =>
				buildEditForm(form, {
					participant,
					action: useUrl(
						`submissions/${submission.id}/participants/${participant.id}`,
					).apiUrl.value,
				}),
			onSaved: onDone,
		});
	}

	function participantNotify({submission, stage, participant}, onDone) {
		openForm({
			id: 'participantNotify',
			title: t('submission.stageParticipants.notify'),
			message: t('stageParticipants.history.messageSent'),
			build: (form) =>
				buildNotifyForm(form, {
					participant,
					participantIds: [session.user.id, participant.userId],
					submission,
					stage,
					action: useUrl(`submissions/${submission.id}/tasks`).apiUrl.value,
					attachments: createAttachments({
						submission,
						canAttachSubmissionFiles: submission.can.attachFiles,
					}),
				}),
			onSaved: onDone,
		});
	}

	function participantRemove({submission, participant}, onDone) {
		confirmRequest({
			title: t('editor.submission.removeStageParticipant'),
			message: t('editor.submission.removeStageParticipant.description'),
			path: `submissions/${submission.id}/participants/${participant.id}`,
			confirmLabel: t('common.ok'),
			onDone: () => {
				notify(t('common.changesSaved'), 'success');
				return onDone();
			},
		});
	}

	function participantLoginAs({submission, participant}) {
		confirmRequest({
			title: t('grid.action.logInAs'),
			message: t('grid.user.confirmLogInAs'),
			path: `users/${participant.userId}/impersonate`,
			method: 'POST',
			confirmLabel: t('common.ok'),
			modalStyle: 'primary',
			// Everything on the page belongs to this account, so all of it is loaded again.
			onDone: () =>
				window.location.assign(
					useUrl(getDashboardPath(participant), {
						workflowSubmissionId: submission.id,
					}).pageUrl.value,
				),
		});
	}

	function participantLogOutAs({submission}) {
		return stopImpersonation(submission.id);
	}

	return {
		participantLogOutAs,
		participantAssign,
		participantEdit,
		participantNotify,
		participantRemove,
		participantLoginAs,
	};
}
