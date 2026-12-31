import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import ActivityLogModal from '@/managers/ActivityManager/ActivityLogModal.vue';
import FileEditModal from './FileEditModal.vue';
import FileSelectModal from './FileSelectModal.vue';
import FileUploadModal from './FileUploadModal.vue';

/**
 * What can be done with files of a submission, also outside of the FileManager.
 * All functions get
 *
 * - `submission`: at least `id` and `locale`
 * - `file`, or for new ones `fileStage` and `owner`: what they are attached to,
 *   with the names of the API, e.g. `{galleyId: 4}`
 * - `title` of the window, where it is not always the same
 *
 * and a function that is called when something has changed.
 */
export function useFileManagerActions() {
	const {t, localize} = useLocalize();
	const {openSideModal} = useModal();
	const {confirmRequest} = useConfirmedRequest();
	const {notify} = useNotify();

	/** Several files can be added in these windows. */
	const onceChanged = (onDone) => ({
		onClose: ({dataChanged}) => dataChanged && onDone(),
	});

	function fileUpload({submission, fileStage, owner, title}, onDone) {
		openSideModal(
			FileUploadModal,
			{
				submission,
				fileStage,
				owner,
				title,
			},
			onceChanged(onDone),
		);
	}

	/** Takes files from other lists of the submission. */
	function fileSelectUpload({submission, fileStage, owner, title}, onDone) {
		openSideModal(
			FileSelectModal,
			{
				submission,
				fileStage,
				owner,
				title,
				fileUpload,
				fileSeeNotes,
			},
			onceChanged(onDone),
		);
	}

	function fileDownloadAll({submission, fileStage, owner}) {
		window.location.href = useUrl(
			`submissions/${submission.id}/files/archive`,
			{
				'fileStages[]': fileStage,
				...owner,
			},
		).apiUrl.value;
	}

	function fileEdit({submission, file}, onDone) {
		openSideModal(FileEditModal, {submission, file, onSaved: onDone});
	}

	function fileSeeNotes({submission, file, name = localize(file.name)}) {
		openSideModal(ActivityLogModal, {
			title: `${t('informationCenter.informationCenter')}: ${name}`,
			submission,
			path: `submissions/${submission.id}/files/${file.id}`,
		});
	}

	function fileDelete({submission, file}, onDone) {
		confirmRequest({
			title: t('common.delete'),
			message: t('common.confirmDelete'),
			path: `submissions/${submission.id}/files/${file.id}`,
			confirmLabel: t('common.ok'),
			onDone: () => {
				notify(t('notification.removedFile'), 'success');
				return onDone();
			},
		});
	}

	return {
		fileUpload,
		fileSelectUpload,
		fileDownloadAll,
		fileEdit,
		fileSeeNotes,
		fileDelete,
	};
}
