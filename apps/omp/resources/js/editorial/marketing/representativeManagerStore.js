import {computed, ref} from 'vue';
import {useExtender} from '@/composables/useExtender';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {loadCodeLists} from '../onix/codeLists.js';
import {buildRepresentativeForm} from './representativeForm.js';
import {useRepresentativeManagerConfig} from './useRepresentativeManagerConfig.js';

/** The agents who sell a book for the press, and the suppliers who deliver it */
export const useRepresentativeManagerStore = defineComponentStore(
	'representativeManager',
	({submission}) => {
		const {t} = useLocalize();
		const extender = useExtender();
		const fns = extender.addFns(useRepresentativeManagerConfig());

		const path = `submissions/${submission.id}/representatives`;
		const {
			items: representatives,
			isLoading,
			openPartForm,
			confirmDeletePart,
		} = useSubmissionParts(path);

		const codes = ref(null);
		loadCodeLists([
			'agentRoles',
			'supplierRoles',
			'representativeIdTypes',
		]).then((lists) => (codes.value = lists));

		function openRepresentativeForm(title, representative) {
			openPartForm({
				id: 'representative',
				title,
				context: {submission, representative},
				build: (form) =>
					buildRepresentativeForm(form, {
						path,
						codes: codes.value,
						representative,
					}),
			});
		}

		return {
			agents: computed(() =>
				representatives.value.filter(({isSupplier}) => !isSupplier),
			),
			suppliers: computed(() =>
				representatives.value.filter(({isSupplier}) => isSupplier),
			),
			columns: computed(() => fns.getColumns({codes: codes.value})),
			isLoading: computed(() => isLoading.value || !codes.value),
			extender,
			getItemActions: (representative) => fns.getItemActions({representative}),
			representativeAdd: () =>
				openRepresentativeForm(t('grid.action.addRepresentative')),
			representativeEdit: ({representative}) =>
				openRepresentativeForm(
					t('grid.action.editRepresentative'),
					representative,
				),
			representativeDelete: ({representative}) =>
				confirmDeletePart(representative, {
					title: t('grid.action.deleteRepresentative'),
					message: t('common.confirmDelete'),
				}),
		};
	},
);
