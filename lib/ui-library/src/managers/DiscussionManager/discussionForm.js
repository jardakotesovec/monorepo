import {markRaw, watch} from 'vue';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {t} from '@/utils/i18n';
import {hasText} from '@/utils/html';
import {loadData} from '@/utils/loadData';
import {
	describeReviews,
	getPersonLabel,
	getRoleNames,
	isTask,
} from './discussions.js';
import DiscussionTemplates from './DiscussionTemplates.vue';

/** Those who can take part now, and those who do already */
export function mergePeople(candidates, participants) {
	const ids = new Set(candidates.map(({id}) => id));

	return [...candidates, ...participants.filter(({id}) => !ids.has(id))];
}

/**
 * What the API takes for the values of the form
 *
 * @param {Object} values
 * @param {Object} context
 * @param {Object|null} context.task - The one that is changed, null for a new one
 * @param {string} context.stage
 * @param {number|null} context.templateId
 */
export function toDiscussionRequest(
	{isTask, dueDate, responsibleId, isStarted, ...values},
	{task, stage, templateId},
) {
	return {
		...values,
		type: isTask ? 'task' : 'discussion',
		...(isTask && {dueDate, responsibleId}),
		// Later it is started with an action of its own.
		...(isTask && task?.type !== 'task' && {isStarted}),
		...(!task && {stage}),
		...(!task && templateId && {templateId}),
	};
}

/**
 * The form of a task or discussion
 *
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {string} options.id
 * @param {string} options.action
 * @param {Object} options.submission
 * @param {string} options.stage
 * @param {Object|null} options.task - With its messages. Null for a new one
 * @param {boolean} options.becomesTask - A discussion shall get the details of a task
 * @param {Object} options.attachments - From useAttachments()
 * @param {number} options.currentUserId
 * @param {Function} options.confirmTemplate - Asks before a template replaces something, and calls its argument
 */
export async function buildDiscussionForm(
	form,
	{
		id,
		action,
		submission,
		stage,
		task,
		becomesTask,
		attachments,
		currentUserId,
		confirmTemplate,
	},
) {
	const candidates =
		(await loadData(`submissions/${submission.id}/taskCandidates`, {stage})) ??
		[];
	const people = mergePeople(candidates, task?.participants ?? []);
	const canChangeText = !task || task.can.updateText;
	const firstMessage = task?.messages.find(({isFirst}) => isFirst);
	const presentFiles = firstMessage?.files ?? [];
	let templateId = null;

	form.initEmptyForm(id, {
		action,
		method: task ? 'PATCH' : 'POST',
		toRequest: (values) => {
			const kept = attachments.attachments.value
				.filter(({source}) => source === 'present')
				.map(({id}) => id);
			const removedFileIds = presentFiles
				.map(({id}) => id)
				.filter((id) => !kept.includes(id));

			return {
				...toDiscussionRequest(values, {task, stage, templateId}),
				...(canChangeText && attachments.getIds()),
				...(removedFileIds.length && {removedFileIds}),
			};
		},
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});

	form.addGroup('details', {
		label: t('common.details'),
		description: t('discussion.form.detailsDescription'),
	});
	form.addField('template', {
		groupId: 'details',
		component: markRaw(DiscussionTemplates),
		isInert: true,
		submissionId: submission.id,
		stage,
		onlyTasks: !!task && isTask(task),
		onChoose: (template) =>
			// Nothing is lost when nothing was written yet.
			form.getValue('title') || hasText(form.getValue('text'))
				? confirmTemplate(() => applyTemplate(template))
				: applyTemplate(template),
	});
	form.addFieldText('title', {
		groupId: 'details',
		label: t('common.name'),
		description: t('discussion.form.detailsNameDescription'),
		size: 'large',
		isRequired: true,
		value: task?.title ?? '',
	});
	form.addFieldOptions('participantIds', 'checkbox', {
		groupId: 'details',
		label: t('editor.submission.stageParticipants'),
		description: t('discussion.form.detailsParticipantsDescription'),
		isRequired: true,
		options: people.map((person) => ({
			value: person.id,
			label: getPersonLabel(person, currentUserId),
			subLabel: getRoleNames(person),
			subLabelSecondary: describeReviews(person),
		})),
		value: task ? task.participants.map(({id}) => id) : [currentUserId],
	});

	form.addGroup('taskInformation', {
		label: t('discussion.form.taskInformation'),
		description: t('discussion.form.taskInfoDescription'),
	});
	form.addFieldCheckbox('isTask', {
		groupId: 'taskInformation',
		label: t('discussion.form.taskInfoLabel'),
		value: becomesTask || (!!task && isTask(task)),
		disabled: !!task && isTask(task),
	});
	form.addFieldDate('dueDate', {
		groupId: 'taskInformation',
		label: t('common.dueDate'),
		description: t('discussion.form.taskInfoDueDateDescription'),
		showWhen: 'isTask',
		isRequired: true,
		min: 'today',
		value: task?.dueDate ?? '',
	});
	form.addFieldOptions('responsibleId', 'radio', {
		groupId: 'taskInformation',
		label: t('discussion.form.taskInfoAssigneesLabel'),
		description: t('discussion.form.taskInfoAssigneesDescription'),
		showWhen: 'isTask',
		isRequired: true,
		options: [],
		value: task?.responsibleId ?? null,
	});
	if (!task || !isTask(task)) {
		form.addFieldSelect('isStarted', {
			groupId: 'taskInformation',
			label: t('submission.query.started'),
			showWhen: 'isTask',
			options: [
				{value: true, label: t('discussion.form.startTaskUponSaving')},
				{value: false, label: t('discussion.form.createDontStartTask')},
			],
			value: true,
		});
	}

	// Only somebody who takes part can be responsible. Who was chosen before is
	// kept: the API says what is wrong, and with the participant the choice is back.
	watch(
		() => form.getValue('participantIds'),
		(ids) => {
			form.getField('responsibleId').options = people
				.filter(({id}) => ids.includes(id))
				.map((person) => ({
					value: person.id,
					label: getPersonLabel(person, currentUserId),
				}));
		},
		{immediate: true, deep: true, flush: 'sync'},
	);

	if (canChangeText) {
		form.addGroup('discussion', {
			label: t('discussion.name'),
			description: t('discussion.form.discussionDescription'),
		});
		form.addFieldRichTextArea('text', {
			groupId: 'discussion',
			label: t('stageParticipants.notify.message'),
			size: 'large',
			isRequired: true,
			...TEXT_EDITOR,
			isMultilingual: false,
			value: firstMessage?.text ?? '',
		});
		attachments.addAttachments(form.getField('text'));
	}

	function applyTemplate(template) {
		templateId = template.id;

		form.setValues({
			title: template.title,
			isTask: isTask(template) || form.getField('isTask').disabled,
			...(isTask(template) && {dueDate: template.dueDate ?? ''}),
			responsibleId: null,
			...(canChangeText && {text: template.text}),
		});
	}
}
