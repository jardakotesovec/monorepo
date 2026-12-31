import {markRaw, watch} from 'vue';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {useLocalize} from '@/composables/useLocalize';
import {localize, t} from '@/utils/i18n';
import {escapeHtml, hasText} from '@/utils/html';
import {loadData} from '@/utils/loadData';
import FieldParticipant from './FieldParticipant.vue';

function addPrivilegeFields(
	form,
	{recommendOnly, canChangeMetadata},
	groupId = 'default',
) {
	if (typeof recommendOnly === 'boolean') {
		form.addFieldOptions('recommendOnly', 'checkbox', {
			groupId,
			label: t('stageParticipants.options'),
			options: [{value: true, label: t('stageParticipants.recommendOnly')}],
			value: recommendOnly,
		});
	}
	if (typeof canChangeMetadata === 'boolean') {
		form.addFieldOptions('canChangeMetadata', 'checkbox', {
			groupId,
			label: t('stageParticipants.submissionEditMetadataOptions'),
			options: [{value: true, label: t('stageParticipants.canChangeMetadata')}],
			value: canChangeMetadata,
		});
	}
}

/** Some of the prepared messages ask for something, which the server keeps in mind. */
function getTemplate(form) {
	const templateId = form.getField('template')?.value;
	return templateId ? {templateId} : {};
}

const {tk} = useLocalize();

/** What a discussion is called if nothing else is said, by stage */
const discussionTitleKeys = {
	submission: tk('mailable.discussionSubmission.name'),
	internalReview: tk('mailable.discussionReview.name'),
	review: tk('mailable.discussionReview.name'),
	copyediting: tk('mailable.discussionCopyediting.name'),
	production: tk('mailable.discussionProduction.name'),
};

/**
 * A title and a text that begin a discussion, and a choice of prepared ones
 *
 * @param {boolean} options.isRequired - If not, nothing is sent without a text
 */
async function addDiscussionFields(
	form,
	{submission, stage, attachments, isRequired},
) {
	const templates =
		(await loadData(`submissions/${submission.id}/taskTemplates`, {
			stage,
			type: 'discussion',
		})) ?? [];

	const usualTitle = t(discussionTitleKeys[stage]);

	form.addGroup('message', {
		label: t('stageParticipants.notify.message'),
	});
	if (templates.length) {
		form.addFieldSelect('template', {
			groupId: 'message',
			label: t('stageParticipants.notify.chooseMessage'),
			size: 'large',
			isInert: true,
			options: [
				{value: '', label: t('common.chooseOne')},
				...templates.map(({id, title}) => ({value: id, label: title})),
			],
			value: '',
		});
	}
	form.addFieldText('title', {
		groupId: 'message',
		label: t('submission.query.subject'),
		size: 'large',
		isRequired,
		value: usualTitle,
	});
	form.addFieldRichTextArea('text', {
		groupId: 'message',
		label: t('stageParticipants.notify.message'),
		size: 'large',
		isRequired,
		...TEXT_EDITOR,
		isMultilingual: false,
		value: '',
	});
	attachments.addAttachments(form.getField('text'));

	watch(
		() => form.getField('template')?.value,
		(id) => {
			const template = templates.find((template) => template.id === id);
			form.setValues({
				title: template?.title ?? usualTitle,
				text: template?.text ?? '',
			});
		},
	);
	if (!isRequired) {
		watch(
			() =>
				hasText(form.getValue('text')) ||
				attachments.attachments.value.length > 0,
			(isWritten) => {
				form.getField('title').isRequired = isWritten;
				form.getField('text').isRequired = isWritten;
			},
		);
	}
}

/**
 * @param {Object} form - The functions of useForm()
 * @param {Object} options
 * @param {Object} options.submission
 * @param {string} options.stage
 * @param {string} options.action
 * @param {Object} options.meta - Of the list of participants
 * @param {Object} options.attachments - From useAttachments()
 */
export async function buildAssignForm(
	form,
	{submission, stage, action, meta, attachments},
) {
	const userGroups = meta.userGroups.filter(({stages}) =>
		stages.includes(stage),
	);
	const getGroup = () =>
		userGroups.find(({id}) => id === form.getValue('userGroupId'));

	form.initEmptyForm('participantAssign', {
		action,
		method: 'POST',
		toRequest: ({
			title,
			text,
			recommendOnly,
			canChangeMetadata,
			...values
		}) => ({
			...values,
			...(getGroup().canChangeMetadata !== null && {canChangeMetadata}),
			...(getGroup().recommendOnly !== null &&
				meta.can.limitDecisions && {recommendOnly}),
			...((hasText(text) || attachments.attachments.value.length > 0) && {
				message: {title, text, ...getTemplate(form), ...attachments.getIds()},
			}),
		}),
	});
	form.addPage('default', {submitButton: {label: t('common.assign')}});
	form.addGroup('default');
	form.addFieldSelect('userGroupId', {
		label: t('common.role'),
		description: t('editor.submission.addStageParticipant.userGroup'),
		size: 'large',
		isRequired: true,
		options: userGroups.map(({id, name}) => ({
			value: id,
			label: localize(name),
		})),
		value: userGroups[0]?.id,
	});
	form.addField('userId', {
		component: markRaw(FieldParticipant),
		label: t('stageParticipants.selectedUser'),
		isRequired: true,
		value: null,
		submissionId: submission.id,
		userGroupId: userGroups[0]?.id,
	});
	addPrivilegeFields(form, {
		recommendOnly: meta.can.limitDecisions ? false : undefined,
		canChangeMetadata: false,
	});

	/** The roles for which there is something to choose */
	const showWithChoice = (privilege) => [
		'userGroupId',
		userGroups.filter((group) => group[privilege] !== null).map(({id}) => id),
	];
	form.getField('canChangeMetadata').showWhen =
		showWithChoice('canChangeMetadata');
	if (meta.can.limitDecisions) {
		form.getField('recommendOnly').showWhen = showWithChoice('recommendOnly');
	}

	// A role brings its usual privileges.
	watch(
		() => form.getValue('userGroupId'),
		() => {
			const group = getGroup();
			form.getField('userId').userGroupId = group.id;
			form.setValue('canChangeMetadata', group.canChangeMetadata ?? false);
			if (meta.can.limitDecisions) {
				form.setValue('recommendOnly', group.recommendOnly ?? false);
			}
		},
		{immediate: true, flush: 'sync'},
	);

	if (meta.can.discuss) {
		await addDiscussionFields(form, {
			submission,
			stage,
			attachments,
			isRequired: false,
		});
	}
}

export function buildEditForm(form, {participant, action}) {
	const {can, recommendOnly, canChangeMetadata} = participant;

	form.initEmptyForm('participantEdit', {action, method: 'PATCH'});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default', {
		label: t('stageParticipants.selectedUser'),
		description: `<strong>${escapeHtml(participant.name)}</strong> (${escapeHtml(localize(participant.userGroup.name))})`,
	});
	addPrivilegeFields(form, {
		recommendOnly: can.changeRecommendOnly ? recommendOnly : undefined,
		canChangeMetadata: can.changeMetadataAccess ? canChangeMetadata : undefined,
	});
}

/** Writes to somebody, which begins a discussion with them. */
export async function buildNotifyForm(
	form,
	{participant, participantIds, submission, stage, action, attachments},
) {
	form.initEmptyForm('participantNotify', {
		action,
		method: 'POST',
		toRequest: (values) => ({
			...values,
			type: 'discussion',
			stage,
			participantIds,
			...getTemplate(form),
			...attachments.getIds(),
		}),
	});
	form.addPage('default', {submitButton: {label: t('email.send')}});
	form.addGroup('default', {
		label: t('stageParticipants.notify.startDiscussion'),
		description: t('stageParticipants.notify.startDiscussion.description', {
			userFullName: escapeHtml(participant.name),
		}),
	});
	await addDiscussionFields(form, {
		submission,
		stage,
		attachments,
		isRequired: true,
	});
}
