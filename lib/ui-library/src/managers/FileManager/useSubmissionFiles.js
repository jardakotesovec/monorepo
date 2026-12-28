import {computed} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {fileLists, groupByList} from './fileLists.js';

/** What reviewers attached is only offered where it is asked for. */
const usualStages = Object.values(fileLists)
	.map(({fileStage}) => fileStage)
	.filter((fileStage) => fileStage !== 'reviewAttachment');

/**
 * The files of all stages the user can see, in groups to choose from
 *
 * @param {number} submissionId
 * @param {Array} [fileStages] - Only these, see fileLists.js
 */
export function useSubmissionFiles(submissionId, fileStages = usualStages) {
	const {t} = useLocalize();
	const path = `submissions/${submissionId}`;

	const {
		data,
		isLoading,
		fetch: fetchFiles,
	} = useFetch(useUrl(`${path}/files`).apiUrl, {
		query: {fileStages},
	});
	const {data: rounds, fetch: fetchRounds} = useFetch(
		useUrl(`${path}/reviewRounds`).apiUrl,
	);

	const files = computed(() => data.value?.data ?? []);
	const groups = computed(() =>
		groupByList(files.value, rounds.value?.data).map((group) => ({
			...group,
			title: [
				t(group.titleKey),
				group.round && t('workflow.reviewRoundN', {number: group.round}),
			]
				.filter(Boolean)
				.join(', '),
		})),
	);

	async function fetch() {
		await fetchFiles();
		// Who sees no files of the review may not be allowed to see its rounds.
		if (!rounds.value && files.value.some(({reviewRoundId}) => reviewRoundId)) {
			await fetchRounds();
		}
	}

	return {files, groups, isLoading, fetch};
}
