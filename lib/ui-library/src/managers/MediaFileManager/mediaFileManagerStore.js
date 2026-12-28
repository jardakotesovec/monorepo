import {computed} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useFileManagerActions} from '@/managers/FileManager/useFileManagerActions.js';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {escapeHtml} from '@/utils/html';
import {buildLinkForm} from './mediaFileForms.js';
import MediaFileManagerAddFileModal from './MediaFileManagerAddFileModal.vue';
import MediaFileManagerBatchLinkImagesModal from './MediaFileManagerBatchLinkImagesModal.vue';
import {groupFiles} from './mediaFileVariants.js';
import {useMediaFileManagerConfig} from './useMediaFileManagerConfig.js';

/** Pictures, sounds and videos for the text of a version */
export const useMediaFileManagerStore = defineComponentStore(
	'mediaFileManager',
	(props) => {
		const {t, localize} = useLocalize();
		const {openForm} = useFormModal();
		const {openSideModal} = useModal();
		const {fileEdit, fileSeeNotes} = useFileManagerActions();
		const {confirmRequest} = useConfirmedRequest();
		const {triggerDataChange} = useDataChanged();
		const extender = useExtender();
		const fns = extender.addFns(useMediaFileManagerConfig());

		const path = `submissions/${props.publication.submissionId}/files`;
		const {
			data,
			isLoading,
			fetch: refresh,
		} = useFetch(useUrl(path).apiUrl, {
			query: {fileStages: ['media'], publicationId: props.publication.id},
		});
		refresh();

		const mediaFiles = computed(() => data.value?.data ?? []);
		const groups = computed(() => groupFiles(mediaFiles.value));
		const canAdd = computed(
			() => data.value?.meta?.canAddTo?.includes('media') ?? false,
		);
		const columns = computed(() => fns.getColumns());

		async function changed() {
			await refresh();
			triggerDataChange();
		}

		function mediaFileAdd() {
			openSideModal(MediaFileManagerAddFileModal, {
				path,
				publicationId: props.publication.id,
				onSaved: changed,
			});
		}

		function mediaFileBatchLinkImages() {
			openSideModal(MediaFileManagerBatchLinkImagesModal, {
				path,
				files: mediaFiles.value,
				onSaved: changed,
			});
		}

		function mediaFileInfo({mediaFile}) {
			fileSeeNotes({submission: props.submission, file: mediaFile});
		}

		function mediaFileEditMetadata({mediaFile}) {
			fileEdit({submission: props.submission, file: mediaFile}, changed);
		}

		function mediaFileManuallyLinkImage({mediaFile}) {
			openForm({
				id: 'mediaFileLink',
				title: t('publication.mediaFiles.manuallyLinkMedia'),
				build: (form) =>
					buildLinkForm(form, {path, mediaFile, files: mediaFiles.value}),
				onSaved: changed,
			});
		}

		function mediaFileDelete({mediaFile}) {
			confirmRequest({
				title: t('publication.mediaFiles.delete'),
				message: t('publication.mediaFiles.confirmDelete', {
					fileName: escapeHtml(localize(mediaFile.name)),
				}),
				path: `${path}/${mediaFile.id}`,
				onDone: changed,
			});
		}

		return {
			mediaFiles,
			groups,
			columns,
			isLoading,
			canAdd,
			extender,
			getItemActions: (mediaFile) => fns.getItemActions({mediaFile}),
			mediaFileAdd,
			mediaFileBatchLinkImages,
			mediaFileInfo,
			mediaFileEditMetadata,
			mediaFileManuallyLinkImage,
			mediaFileDelete,
		};
	},
);
