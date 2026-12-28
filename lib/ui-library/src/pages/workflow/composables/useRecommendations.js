import {computed} from 'vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';

/** Every editor has one recommendation in a round: the last. */
export function lastOfEveryEditor(decisions, reviewRoundId) {
	const last = new Map();
	for (const decision of decisions) {
		if (
			!decision.isRecommendation ||
			decision.reviewRoundId !== reviewRoundId
		) {
			continue;
		}
		const before = last.get(decision.editor.id);
		if (!before || before.id < decision.id) {
			last.set(decision.editor.id, decision);
		}
	}
	return [...last.values()];
}

/** The recommendations for a round of reviews, loaded for the box that shows them. */
export function useRecommendations(props) {
	const session = useSessionStore();
	const {data, fetch} = useFetch(
		useUrl(`submissions/${props.submission.id}/decisions`).apiUrl,
	);
	const recommendations = computed(() =>
		lastOfEveryEditor(data.value?.data ?? [], props.reviewRound.id),
	);

	fetch();
	useDataChanged(() => fetch());

	return {
		isLoaded: computed(() => !!data.value),
		labels: computed(() => recommendations.value.map(({label}) => label)),
		own: computed(() =>
			recommendations.value.find(({editor}) => editor.id === session.user.id),
		),
	};
}
