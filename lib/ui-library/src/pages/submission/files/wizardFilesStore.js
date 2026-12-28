import {computed, ref} from 'vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDataChanged} from '@/composables/useDataChanged';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';
import {useSubmissionWizardPageStore} from '../submissionWizardPageStore.js';

/**
 * The files of a draft. Several can be uploaded at the same time, then the
 * author says of each what it is.
 */
export const useWizardFilesStore = defineComponentStore(
	'wizardFiles',
	({submission}) => {
		const {t, localize} = useLocalize();
		const {notify} = useNotify();
		const {openForm} = useFormModal();
		const {confirmRequest} = useConfirmedRequest();
		const {triggerDataChange} = useDataChanged();
		const page = useSubmissionWizardPageStore();

		const path = `submissions/${submission.id}/files`;
		const {data, fetch: refresh} = useFetch(useUrl(path).apiUrl, {
			query: {fileStages: ['submission']},
		});
		refresh();
		const files = computed(() => data.value?.data ?? []);

		const genres = ref([]);
		loadData('genres').then((loaded) => {
			genres.value = (loaded ?? []).filter(
				({isEnabled, isDependent}) => isEnabled && !isDependent,
			);
		});
		/** What most files are, such as the text of the article */
		const mainGenres = computed(() =>
			genres.value.filter(({isSupplementary}) => !isSupplementary),
		);

		/** @param {Object} [file] - What was added or changed, as the API answered. Without it the list is loaded again. */
		async function changed(file) {
			if (!file) {
				await refresh();
			} else {
				const isKnown = files.value.some(({id}) => id === file.id);
				data.value.data = isKnown
					? files.value.map((old) => (old.id === file.id ? file : old))
					: [...files.value, file];
			}
			// Nothing else on the page depends on the files.
			if (page.getProblems('files').length) {
				triggerDataChange();
			}
		}

		/** `{id, name, progress, errors}`, on their way or refused */
		const uploads = ref([]);

		/** From FileUploader: a finished upload has another id and no progress. */
		async function setUploads(items) {
			const finished = items.filter(({progress}) => progress === undefined);
			// They stay in the list until they are among the files of the submission.
			uploads.value = items.map((item) =>
				finished.includes(item) ? {...item, progress: 100, errors: []} : item,
			);

			await Promise.all(finished.map(attach));
		}

		async function attach({id}) {
			const {data, validationError} = await sendForm(path, 'POST', {
				uploadId: id,
				fileStage: 'submission',
			});
			if (validationError) {
				uploads.value = uploads.value.map((upload) =>
					upload.id === id
						? {...upload, errors: Object.values(validationError.errors).flat()}
						: upload,
				);
				return;
			}
			if (data && !uploads.value.some((upload) => upload.id === id)) {
				// It was cancelled while the file was on its way into the submission.
				await sendForm(`${path}/${data.id}`, 'DELETE');
			} else if (data) {
				await changed(data);
			}
			forgetUpload(id);
		}

		function forgetUpload(id) {
			uploads.value = uploads.value.filter((upload) => upload.id !== id);
		}

		async function setGenre(file, genreId) {
			const {data} = await sendForm(`${path}/${file.id}`, 'PATCH', {genreId});
			if (data) {
				notify(t('form.saved'), 'success');
			}
			// If it failed, the file may be gone, deleted in another window.
			await changed(data);
		}

		function editFile(file) {
			openForm({
				id: 'wizardFile',
				title: t('common.editItem', {name: localize(file.name)}),
				build: (form) => {
					form.initEmptyForm('wizardFile', {
						action: useUrl(`${path}/${file.id}`).apiUrl.value,
						method: 'PATCH',
					});
					form.addPage('default', {submitButton: {label: t('common.save')}});
					form.addGroup('default');
					form.addFieldOptions('genreId', 'radio', {
						label: t('submission.submit.genre.label'),
						description: t('submission.submit.genre.description'),
						isRequired: true,
						options: genres.value.map(({id, name}) => ({
							value: id,
							label: localize(name),
						})),
						value: file.genreId,
					});
				},
				onSaved: changed,
			});
		}

		function removeFile(file, onRemoved) {
			confirmRequest({
				title: t('common.remove'),
				message: t('submission.submit.removeConfirm'),
				path: `${path}/${file.id}`,
				onDone: async () => {
					await changed();
					onRemoved();
				},
				// If it failed, the file may be gone, deleted in another window.
				onClosed: refresh,
			});
		}

		return {
			files,
			mainGenres,
			uploads,
			setUploads,
			forgetUpload,
			setGenre,
			editFile,
			removeFile,
		};
	},
);
