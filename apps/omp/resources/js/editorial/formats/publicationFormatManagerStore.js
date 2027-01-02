import {computed, ref} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import GalleyDependentFilesModal from '@/managers/GalleyManager/GalleyDependentFilesModal.vue';
import {useFileManagerActions} from '@/managers/FileManager/useFileManagerActions.js';
import {useSessionStore} from '@/stores/sessionStore';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {loadData} from '@/utils/loadData.js';
import {loadCodeLists} from '../onix/codeLists.js';
import ProductModal from '../product/ProductModal.vue';
import {buildFileTermsForm} from '../sales/fileTermsForm.js';
import {
	buildFileChapterForm,
	buildPublicationFormatForm,
} from './publicationFormatForms.js';
import {usePublicationFormatManagerConfig} from './usePublicationFormatManagerConfig.js';

export const usePublicationFormatManagerStore = defineComponentStore(
	'publicationFormatManager',
	(props) => {
		const {submission, publication} = props;
		const {t} = useLocalize();
		const {confirmRequest} = useConfirmedRequest();
		const {openSideModal} = useModal();
		const {fileUpload, fileSelectUpload, fileEdit, fileDelete, fileSeeNotes} =
			useFileManagerActions();
		const extender = useExtender();
		const fns = extender.addFns(usePublicationFormatManagerConfig());

		const version = `submissions/${submission.id}/publications/${publication.id}`;
		const path = `${version}/publicationFormats`;
		const {
			items: formats,
			isLoading,
			ordering,
			changed,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'publicationFormatIds');

		const chapters = ref([]);
		async function loadChapters() {
			chapters.value = (await loadData(`${version}/chapters`)) ?? [];
		}
		loadChapters();
		const productForms = ref([]);
		loadCodeLists(['productForms']).then((lists) => {
			productForms.value = lists.productForms;
		});
		useDataChanged(loadChapters);

		function openFormatForm(title, format) {
			openPartForm({
				id: 'publicationFormat',
				title,
				context: {publication, format},
				build: (form) =>
					buildPublicationFormatForm(form, {path, publication, format}),
			});
		}

		return {
			formats,
			formatsWithFiles: computed(() =>
				formats.value.filter(
					({isPhysical, remoteUrl}) => !isPhysical && !remoteUrl,
				),
			),
			columns: computed(() =>
				fns.getColumns({productForms: productForms.value}),
			),
			isLoading,
			ordering: computed(() =>
				props.publication.can.manageGalleys ? ordering : null,
			),
			extender,
			getItemActions: (format) => fns.getItemActions({format}),
			getFileColumns: (format) =>
				fns.getFileColumns({format, chapters: chapters.value}),
			getFileActions: (args) =>
				fns.getFileActions({...args, chapters: chapters.value}),

			formatAdd: () => openFormatForm(t('grid.action.addFormat')),
			formatEdit: ({format}) =>
				openFormatForm(t('grid.action.editFormat'), format),
			/** An ISBN is in both, and closed without a change there is little to load. */
			formatProduct: ({format}) =>
				openSideModal(
					ProductModal,
					{submission, publication, format},
					{onClose: changed},
				),
			formatDelete: ({format}) =>
				confirmDeletePart(format, {
					title: t('grid.action.deleteFormat'),
					message: t('common.confirmDelete'),
				}),
			/** Readers get it at once, or no longer. */
			formatSwitch: ({format}) =>
				confirmRequest({
					title: t('grid.catalogEntry.availableRepresentation.title'),
					message: format.isAvailable
						? t('grid.catalogEntry.availableRepresentation.removeMessage')
						: t('grid.catalogEntry.availableRepresentation.message'),
					path: `${path}/${format.id}`,
					method: 'PATCH',
					body: {isAvailable: !format.isAvailable},
					confirmLabel: t('common.ok'),
					modalStyle: 'primary',
					onDone: changed,
				}),

			fileAdd: ({format}) =>
				fileUpload(
					{
						submission,
						fileStage: 'galley',
						owner: {publicationFormatId: format.id},
						title: t('submission.upload.proof'),
					},
					changed,
				),
			fileSelect: ({format}) =>
				fileSelectUpload(
					{
						submission,
						fileStage: 'galley',
						owner: {publicationFormatId: format.id},
						title: t('editor.submission.selectFiles'),
					},
					changed,
				),
			fileEdit: ({file}) => fileEdit({submission, file}, changed),
			fileDelete: ({file}) => fileDelete({submission, file}, changed),
			fileManageDependentFiles: ({file}) =>
				openSideModal(GalleyDependentFilesModal, {submission, file}),
			fileMoreInfo: ({file}) => fileSeeNotes({submission, file}),
			fileTerms: ({format, file: {id}}) =>
				openPartForm({
					id: 'publicationFormatFileTerms',
					title: t('editor.monograph.approvedProofs.edit'),
					build: (form) =>
						buildFileTermsForm(form, {
							path: `${path}/${format.id}/files/${id}/terms`,
							terms: format.fileTerms.find(({fileId}) => fileId === id),
							canSell: useSessionStore().context.features.sales,
						}),
				}),
			fileChapter: ({file}) =>
				openPartForm({
					id: 'publicationFormatFileChapter',
					title: t('submission.chapter'),
					build: (form) =>
						buildFileChapterForm(form, {
							submission,
							file,
							chapters: chapters.value,
						}),
				}),
		};
	},
);
