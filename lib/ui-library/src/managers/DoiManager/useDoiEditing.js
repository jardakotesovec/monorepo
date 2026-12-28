import {computed, ref} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {getDoiKey} from './doiItems.js';

/**
 * To type in, change and remove DOIs. Each is saved on its own: what is wrong
 * with one of them stands at its field, and the others are saved all the same.
 *
 * @param {Function} getDois - Returns the DOIs from the API
 * @param {Function} onSaved - Is called when at least one has changed
 */
export function useDoiEditing(getDois, onSaved) {
	const {t} = useLocalize();
	const {notify} = useNotify();

	const isEditing = ref(false);
	const isSaving = ref(false);
	const typed = ref({});
	const errors = ref({});
	/** An agency that knows a DOI would not hear of the change. */
	const canEdit = computed(() => getDois().some(({can}) => can.update));

	function start() {
		typed.value = Object.fromEntries(
			getDois().map((doi) => [getDoiKey(doi), doi.doi ?? '']),
		);
		errors.value = {};
		isEditing.value = true;
	}

	function cancel() {
		isEditing.value = false;
	}

	async function save() {
		const changed = getDois().filter(
			(doi) => typed.value[getDoiKey(doi)].trim() !== (doi.doi ?? ''),
		);

		isSaving.value = true;
		errors.value = {};
		for (const doi of changed) {
			const key = getDoiKey(doi);
			const problem = await saveDoi(doi, typed.value[key].trim() || null);
			if (problem) {
				errors.value = {...errors.value, [key]: problem};
			}
		}
		isSaving.value = false;

		const failed = Object.keys(errors.value).length;
		if (failed) {
			notify(t('manager.dois.update.partialFailure'), 'warning');
		} else {
			isEditing.value = false;
		}
		if (changed.length > failed) {
			notify(t('manager.dois.update.success'), 'success');
			await onSaved();
		}
	}

	return {isEditing, isSaving, typed, errors, canEdit, start, cancel, save};
}

/** @returns {Promise<string|null>} What is wrong with it */
async function saveDoi({type, id}, doi) {
	let problem = null;
	const {fetch, validationError} = useFetch(
		useUrl(`dois/${type}/${id}`).apiUrl,
		{
			method: 'PUT',
			body: {doi},
			expectValidationError: true,
			// Something else has it, or it is registered.
			onError: ({status, data}) => {
				if (status === 409) {
					problem = data.detail;
				}
				return status === 409;
			},
		},
	);
	await fetch();

	return validationError.value?.errors?.doi?.join(' ') ?? problem;
}
