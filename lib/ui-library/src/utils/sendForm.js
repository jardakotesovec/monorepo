import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/**
 * Sends what a form with `customSubmit` has collected, and returns what
 * `customSubmit` has to return.
 *
 * @param {string} path - In the API, below the journal
 */
export async function sendForm(path, method, body) {
	const {fetch, data, isSuccess, validationError} = useFetch(
		useUrl(path).apiUrl,
		{method, body, expectValidationError: true},
	);
	await fetch();
	return {
		data: isSuccess.value ? (data.value?.data ?? {}) : null,
		validationError: validationError.value,
	};
}
