import {markRaw, ref} from 'vue';
import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import AttachedFiles from './AttachedFiles.vue';
import {toAttachmentIds} from './attachments.js';
import FileAttacherModal from './FileAttacherModal.vue';

/**
 * Files that are sent with a message
 *
 * @param {Array} sources - From where files can be taken:
 *   - `{type: 'upload'}`, from the computer
 *   - `{type: 'submissionFile', props: {submissionId, fileStages}}`
 *   - `{type: 'libraryFile', props: {submissionId}}`
 * @param {Ref<Array>} [attachments] - What is attached, see toAttachment()
 */
export function useAttachments(sources, attachments = ref([])) {
	const {t} = useLocalize();
	const {openSideModal} = useModal();

	function openAttacher() {
		openSideModal(FileAttacherModal, {
			sources: sources.filter(
				({type}) => type !== 'submissionFile' || app.hasWorkflowFiles,
			),
			attachments: attachments.value,
			onAttach: (chosen) => (attachments.value = chosen),
		});
	}

	function removeAttachment({key}) {
		attachments.value = attachments.value.filter((file) => file.key !== key);
	}

	/** For `init.setup` of a rich text field with `pkpAttachFiles` in its toolbar */
	function addAttachButton(editor) {
		editor.ui.registry.addButton('pkpAttachFiles', {
			icon: 'upload',
			text: t('common.attachFiles'),
			onAction: openAttacher,
		});
	}

	/**
	 * Gives a rich text field a button to attach files, and lists them below the text.
	 *
	 * @param {Object} field - From getField() of a form, or an object with props of the field
	 */
	function addAttachments(field) {
		field.toolbar = `${field.toolbar} | pkpAttachFiles`;
		field.init = {...field.init, setup: addAttachButton};
		field.footerComponent = {
			name: markRaw(AttachedFiles),
			componentProps: {attachments, onRemove: removeAttachment},
		};
	}

	return {
		attachments,
		openAttacher,
		removeAttachment,
		addAttachments,
		addAttachButton,
		/** For the API, see toAttachmentIds() */
		getIds: () => toAttachmentIds(attachments.value),
	};
}

/**
 * From where files for a message about a submission are taken
 *
 * @param {Object} submission
 * @param {boolean} withSubmissionFiles - Only the editorial team can send those
 * @param {Array} [fileStages] - Which of them, see fileLists.js
 */
export function getSubmissionFileSources(
	submission,
	withSubmissionFiles,
	fileStages,
) {
	return [
		{type: 'upload'},
		...(withSubmissionFiles
			? [
					{
						type: 'submissionFile',
						props: {submissionId: submission.id, fileStages},
					},
				]
			: []),
	];
}
