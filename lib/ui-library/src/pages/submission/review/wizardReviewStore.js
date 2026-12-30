import {ref} from 'vue';
import {defineComponentStore} from '@/utils/defineComponentStore';
import {useSessionStore} from '@/stores/sessionStore';
import {loadData} from '@/utils/loadData.js';

/** The lists of a draft that the author reads again before submitting. Null until they are loaded. */
export const useWizardReviewStore = defineComponentStore(
	'wizardReview',
	({submission, publication}) => {
		const submissionPath = `submissions/${submission.id}`;
		const publicationPath = `${submissionPath}/publications/${publication.id}`;

		function useList(path, query) {
			const items = ref(null);
			loadData(path, query).then((loaded) => (items.value = loaded ?? []));
			return items;
		}

		return {
			files: useList(`${submissionPath}/files`, {fileStages: ['submission']}),
			contributors: useList(`${publicationPath}/contributors`),
			dataCitations: useList(`${publicationPath}/dataCitations`),
			funders: useList(`${submissionPath}/funders`),
			// Without the step nobody shows them, and an application without reviews has none.
			reviewerSuggestions: useSessionStore().context.features
				.reviewerSuggestions
				? useList(`${submissionPath}/reviewerSuggestions`)
				: ref([]),
		};
	},
);
