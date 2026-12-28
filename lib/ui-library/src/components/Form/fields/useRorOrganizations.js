import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';

/** Organisations are searched at ror.org, and the API can only store those it knows. */
export function useRorOrganizations() {
	/**
	 * Lets the API ask the registry for the organisation.
	 *
	 * @param {string} ror
	 * @return {Promise<boolean>} False if it could not. The user was told so.
	 */
	async function learnRorOrganization(ror) {
		const {fetch, isSuccess} = useFetch(useUrl('rorOrganizations').apiUrl, {
			method: 'POST',
			body: {ror},
		});
		await fetch();
		return !!isSuccess.value;
	}

	return {learnRorOrganization};
}
