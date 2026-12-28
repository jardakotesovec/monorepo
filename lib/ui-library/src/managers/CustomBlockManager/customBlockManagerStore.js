import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSavedFormsStore} from '@/stores/savedFormsStore';
import {buildCustomBlockForm, CUSTOM_BLOCK_FORM} from './customBlockForm.js';
import {useCustomBlockManagerConfig} from './useCustomBlockManagerConfig.js';

/** Texts for the sidebar. Where they are shown is chosen with the other blocks, see addSidebarField(). */
export const useCustomBlockManagerStore = defineComponentStore(
	'customBlockManager',
	() => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useCustomBlockManagerConfig());

		const {
			data,
			isLoading,
			fetch: fetchBlocks,
		} = useFetch(useUrl('customBlocks').apiUrl);
		fetchBlocks();

		const blocks = computed(() => data.value?.data ?? []);
		const columns = computed(() => fns.getColumns());

		function openBlockForm(title, block) {
			openForm({
				id: CUSTOM_BLOCK_FORM,
				title,
				build: (form) => buildCustomBlockForm(form, block),
				onSaved: fetchBlocks,
			});
		}

		function customBlockAdd() {
			openBlockForm(t('plugins.generic.customBlockManager.addBlock'));
		}

		function customBlockEdit(block) {
			openBlockForm(t('common.edit'), block);
		}

		function customBlockDelete({key}) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				path: `customBlocks/${key}`,
				onDone: () => {
					notify(t('common.changesSaved'), 'success');
					// The form with the sidebar still offers it.
					useSavedFormsStore().tellSaved(CUSTOM_BLOCK_FORM);
					return fetchBlocks();
				},
			});
		}

		return {
			blocks,
			columns,
			isLoading,
			extender,
			getItemActions: (block) => fns.getItemActions(block),
			customBlockAdd,
			customBlockEdit,
			customBlockDelete,
		};
	},
);
