import {computed} from 'vue';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {useFileManagerActions} from '@/managers/FileManager/useFileManagerActions.js';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildGalleyFileForm, buildGalleyForm} from './galleyForms.js';
import GalleyDependentFilesModal from './GalleyDependentFilesModal.vue';
import {useGalleyManagerConfig} from './useGalleyManagerConfig.js';

/** The forms in which a version can be read, e.g. PDF */
export const useGalleyManagerStore = defineComponentStore(
	'galleyManager',
	(props) => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const {fileEdit, fileSeeNotes} = useFileManagerActions();
		const extender = useExtender();
		const fns = extender.addFns(useGalleyManagerConfig());

		const path = `submissions/${props.publication.submissionId}/publications/${props.publication.id}/galleys`;
		const {
			items: galleys,
			isLoading,
			ordering,
			changed,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'galleyIds');

		const columns = computed(() => fns.getColumns());

		function galleyAdd() {
			openPartForm({
				id: 'galley',
				title: t('submission.layout.newGalley'),
				context: {publication: props.publication},
				build: (form) =>
					buildGalleyForm(form, {path, publication: props.publication}),
			});
		}

		function galleyEdit({galley}) {
			openPartForm({
				id: 'galley',
				title: t('submission.layout.editGalley'),
				context: {publication: props.publication, galley},
				build: (form) =>
					buildGalleyForm(form, {path, publication: props.publication, galley}),
			});
		}

		function galleyChangeFile({galley}) {
			openPartForm({
				id: 'galleyFile',
				title: t('submission.upload.proof'),
				build: (form) =>
					buildGalleyFileForm(form, {publication: props.publication, galley}),
			});
		}

		function galleyEditFileMetadata({galley: {file}}) {
			fileEdit({submission: props.submission, file}, changed);
		}

		function galleyManageDependentFiles({galley: {file}}) {
			openSideModal(GalleyDependentFilesModal, {
				submission: props.submission,
				file,
			});
		}

		function galleyMoreInfo({galley: {file, label}}) {
			fileSeeNotes({submission: props.submission, file, name: label});
		}

		function galleyDelete({galley}) {
			confirmDeletePart(galley, {
				title: t('common.delete'),
				message: t('submission.layout.confirmDeleteGalley'),
			});
		}

		return {
			galleys,
			columns,
			isLoading,
			ordering: computed(() =>
				props.publication.can.manageGalleys ? ordering : null,
			),
			extender,
			getItemActions: (galley) =>
				fns.getItemActions({galley, publication: props.publication}),
			galleyAdd,
			galleyEdit,
			galleyChangeFile,
			galleyEditFileMetadata,
			galleyManageDependentFiles,
			galleyMoreInfo,
			galleyDelete,
		};
	},
);
