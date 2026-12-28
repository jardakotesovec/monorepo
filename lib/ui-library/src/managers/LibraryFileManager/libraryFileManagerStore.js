import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import {getLibraryFileTypes} from './libraryFileTypes.js';
import {buildLibraryFileForm} from './libraryFileForm.js';
import {useLibraryFileManagerConfig} from './useLibraryFileManagerConfig.js';

/** The files that editors share, such as contracts and templates: of the journal, or of one submission */
export const useLibraryFileManagerStore = defineComponentStore(
	'libraryFileManager',
	(props) => {
		const {t} = useLocalize();
		const {openForm} = useFormModal();
		const {notify} = useNotify();
		const {confirmRequest} = useConfirmedRequest();
		const extender = useExtender();
		const fns = extender.addFns(useLibraryFileManagerConfig());

		const path = props.submissionId
			? `submissions/${props.submissionId}/libraryFiles`
			: 'libraryFiles';
		// Everybody who sees the library of a submission can add to it.
		const canAdd =
			!!props.submissionId || useSessionStore().can('manageSettings');

		const {data, isLoading, fetch: fetchFiles} = useFetch(useUrl(path).apiUrl);
		fetchFiles();

		const files = computed(() =>
			getLibraryFileTypes().flatMap(({value}) =>
				(data.value?.data ?? []).filter(({type}) => type === value),
			),
		);
		const columns = computed(() => fns.getColumns());

		function changed() {
			notify(t('common.changesSaved'), 'success');
			return fetchFiles();
		}

		function openLibraryFileForm(title, file) {
			openForm({
				id: 'libraryFile',
				title,
				build: (form) =>
					buildLibraryFileForm(form, {
						path,
						canBePublic: !props.submissionId,
						file,
					}),
				onSaved: fetchFiles,
			});
		}

		function fileAdd() {
			openLibraryFileForm(t('grid.action.addFile'));
		}

		function fileEdit(file) {
			openLibraryFileForm(t('grid.action.editFile'), file);
		}

		function fileDelete(file) {
			confirmRequest({
				title: t('common.delete'),
				message: t('common.confirmDelete'),
				confirmLabel: t('common.ok'),
				path: `${path}/${file.id}`,
				onDone: changed,
			});
		}

		return {
			files,
			columns,
			isLoading,
			canAdd,
			extender,
			getItemActions: (file) => fns.getItemActions(file),
			fileAdd,
			fileEdit,
			fileDelete,
		};
	},
	{requireNamespace: true},
);
