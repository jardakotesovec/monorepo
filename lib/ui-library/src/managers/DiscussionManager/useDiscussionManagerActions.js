import {ref} from 'vue';
import {toAttachment} from '@/components/FileAttacher/attachments';
import {
	getSubmissionFileSources,
	useAttachments,
} from '@/components/FileAttacher/useAttachments';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {buildDiscussionForm} from './discussionForm.js';
import DiscussionFormModal from './DiscussionFormModal.vue';
import DiscussionHistoryModal from './DiscussionHistoryModal.vue';
import DiscussionViewModal from './DiscussionViewModal.vue';

/**
 * What can be done with the tasks and discussions of a submission. All
 * functions get `submission` and `stage`, those for one of them `task`, and a
 * function that is called when something has changed.
 */
export function useDiscussionManagerActions() {
	const {t} = useLocalize();
	const {openDialog, openSideModal} = useModal();
	const {confirmRequest} = useConfirmedRequest();
	const {notify} = useNotify();
	const session = useSessionStore();

	function openForm({submission, stage, task, becomesTask = false}, onDone) {
		const path = `submissions/${submission.id}/tasks`;
		const files =
			task?.messages
				.find(({isFirst}) => isFirst)
				?.files.map((file) => toAttachment('present', file)) ?? [];
		const attachments = useAttachments(
			getSubmissionFileSources(submission, submission.can.attachFiles),
			ref(files),
		);

		openSideModal(DiscussionFormModal, {
			stage,
			task,
			startAt: becomesTask ? 'taskInformation' : undefined,
			build: (form) =>
				buildDiscussionForm(form, {
					id: 'discussion',
					action: useUrl(task ? `${path}/${task.id}` : path).apiUrl.value,
					submission,
					stage,
					task,
					becomesTask,
					attachments,
					currentUserId: session.user.id,
					confirmTemplate,
				}),
			onSaved: () => {
				notify(t('common.changesSaved'), 'success');
				return onDone();
			},
		});
	}

	function confirmTemplate(apply) {
		openDialog({
			title: t('taskTemplate.apply'),
			message: t('taskTemplate.applyConfirmation'),
			modalStyle: 'negative',
			actions: [
				{
					label: t('common.yes'),
					isWarnable: true,
					callback: (close) => {
						apply();
						close();
					},
				},
				{label: t('common.no'), callback: (close) => close()},
			],
		});
	}

	function discussionAdd({submission, stage}, onDone) {
		openForm({submission, stage, task: null}, onDone);
	}

	/** The list does not have the messages, so they are loaded. */
	async function discussionEdit(
		{submission, stage, task, becomesTask},
		onDone,
	) {
		const {data, fetch} = useFetch(
			useUrl(`submissions/${submission.id}/tasks/${task.id}`).apiUrl,
		);
		await fetch();
		if (data.value) {
			openForm({submission, stage, task: data.value.data, becomesTask}, onDone);
		}
	}

	function discussionAddTaskDetails(args, onDone) {
		return discussionEdit({...args, becomesTask: true}, onDone);
	}

	function discussionView({submission, stage, task}, onDone) {
		openSideModal(DiscussionViewModal, {
			submission,
			task,
			onEdit: (loaded, onSaved) =>
				openForm({submission, stage, task: loaded}, onSaved),
			onChanged: onDone,
		});
	}

	function discussionHistory({submission, task}) {
		openSideModal(DiscussionHistoryModal, {submission, task});
	}

	function discussionDelete({submission, task}, onDone) {
		confirmRequest({
			title: t('common.delete'),
			message: t('common.confirmDelete'),
			path: `submissions/${submission.id}/tasks/${task.id}`,
			onDone: () => {
				notify(t('common.changesSaved'), 'success');
				return onDone();
			},
		});
	}

	/** These do it at once: whoever calls them has asked before. */
	async function changeState({submission, task}, step, onDone) {
		const {fetch} = useFetch(
			useUrl(`submissions/${submission.id}/tasks/${task.id}/${step}`).apiUrl,
			{method: 'POST'},
		);
		await fetch();
		// Also after an error, which means that somebody else was faster.
		await onDone();
	}
	const discussionStart = (args, onDone) => changeState(args, 'start', onDone);
	const discussionClose = (args, onDone) => changeState(args, 'close', onDone);
	const discussionReopen = (args, onDone) =>
		changeState(args, 'reopen', onDone);

	return {
		discussionAdd,
		discussionView,
		discussionEdit,
		discussionAddTaskDetails,
		discussionHistory,
		discussionDelete,
		discussionStart,
		discussionClose,
		discussionReopen,
	};
}
