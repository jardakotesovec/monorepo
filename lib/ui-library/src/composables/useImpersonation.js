import {computed} from 'vue';
import {useSessionStore} from '@/stores/sessionStore';
import {useFetch} from './useFetch';
import {useUrl} from './useUrl';

/** The way back for somebody who works as another user */
export function useImpersonation() {
	const session = useSessionStore();
	/** The person who is really there, or null */
	const impersonator = computed(() => session.user.impersonator);
	const {fetch, isSuccess} = useFetch(useUrl('me/impersonation').apiUrl, {
		method: 'DELETE',
	});

	/** @param {Number|String} [submissionId] - What is open now, to go on with it */
	async function stopImpersonation(submissionId) {
		await fetch();
		if (isSuccess.value) {
			// Everything on the page belongs to the other account, so all of it is loaded again.
			window.location.assign(
				useUrl(
					'dashboard',
					submissionId ? {workflowSubmissionId: submissionId} : {},
				).pageUrl.value,
			);
		}
	}

	return {impersonator, stopImpersonation};
}
