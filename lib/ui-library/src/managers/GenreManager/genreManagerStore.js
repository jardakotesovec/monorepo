import {computed} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useExtender} from '@/composables/useExtender';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useSavedOrdering} from '@/composables/useSavedOrdering';
import {useUrl} from '@/composables/useUrl';
import {buildGenreForm} from './genreForm.js';
import {useGenreManagerConfig} from './useGenreManagerConfig.js';

/** The kinds of files that belong to a submission */
export const useGenreManagerStore = defineComponentStore('genreManager', () => {
	const {t} = useLocalize();
	const {openForm} = useFormModal();
	const {notify} = useNotify();
	const {confirmRequest} = useConfirmedRequest();
	const extender = useExtender();
	const fns = extender.addFns(useGenreManagerConfig());

	const {
		data,
		isLoading,
		fetch: fetchGenres,
	} = useFetch(useUrl('genres').apiUrl);
	fetchGenres();

	const genres = computed(() => data.value?.data ?? []);
	const columns = computed(() => fns.getColumns());

	const ordering = useSavedOrdering({
		items: genres,
		apiUrl: useUrl('genres/order').apiUrl,
		name: 'genreIds',
		onSaved: fetchGenres,
	});

	function changed() {
		notify(t('common.changesSaved'), 'success');
		return fetchGenres();
	}

	function openGenreForm(title, genre) {
		openForm({
			id: 'genre',
			title,
			build: (form) => buildGenreForm(form, genre),
			onSaved: fetchGenres,
		});
	}

	function genreAdd() {
		openGenreForm(t('grid.action.addGenre'));
	}

	function genreEdit(genre) {
		openGenreForm(t('grid.action.editGenre'), genre);
	}

	function genreDelete(genre) {
		confirmRequest({
			title: t('grid.action.deleteGenre'),
			message: genre.isDefault
				? t('manager.genres.confirmDeleteDefault')
				: t('common.confirmDelete'),
			path: `genres/${genre.id}`,
			onDone: changed,
		});
	}

	/** Brings back those that were deleted, and the original texts of the others. */
	function genreRestoreDefaults() {
		confirmRequest({
			title: t('grid.action.restoreDefaults'),
			message: t('grid.action.restoreDefaults.confirm'),
			path: 'genres/restoreDefaults',
			method: 'POST',
			onDone: changed,
		});
	}

	return {
		genres,
		columns,
		isLoading,
		ordering,
		extender,
		getItemActions: (genre) => fns.getItemActions(genre),
		genreAdd,
		genreEdit,
		genreDelete,
		genreRestoreDefaults,
	};
});
