import {computed} from 'vue';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {buildDataCitationForm} from './dataCitationForm.js';
import DataCitationViewModal from './DataCitationViewModal.vue';
import {useDataCitationManagerConfig} from './useDataCitationManagerConfig.js';

/** The datasets that an article is about or uses */
export const useDataCitationManagerStore = defineComponentStore(
	'dataCitationManager',
	(props) => {
		const {t} = useLocalize();
		const {openSideModal} = useModal();
		const extender = useExtender();
		const fns = extender.addFns(useDataCitationManagerConfig());

		const path = `submissions/${props.publication.submissionId}/publications/${props.publication.id}/dataCitations`;
		const {
			items: dataCitations,
			isLoading,
			ordering,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path, 'dataCitationIds');

		const columns = computed(() => fns.getColumns());

		function dataCitationAdd() {
			openPartForm({
				id: 'dataCitation',
				title: t('submission.dataCitations.addModal.title'),
				build: (form) => buildDataCitationForm(form, path),
			});
		}

		function dataCitationEdit({dataCitation}) {
			openPartForm({
				id: 'dataCitation',
				title: t('submission.dataCitations.editModal.title'),
				build: (form) => buildDataCitationForm(form, path, dataCitation),
			});
		}

		function dataCitationView({dataCitation}) {
			openSideModal(DataCitationViewModal, {dataCitation});
		}

		function dataCitationDelete({dataCitation}) {
			confirmDeletePart(dataCitation, {
				title: t('common.delete'),
				message: t('common.confirmDelete'),
			});
		}

		return {
			dataCitations,
			columns,
			isLoading,
			ordering: computed(() =>
				props.publication.can.update ? ordering : null,
			),
			extender,
			getItemActions: (dataCitation) =>
				fns.getItemActions({dataCitation, publication: props.publication}),
			dataCitationAdd,
			dataCitationEdit,
			dataCitationView,
			dataCitationDelete,
		};
	},
);
