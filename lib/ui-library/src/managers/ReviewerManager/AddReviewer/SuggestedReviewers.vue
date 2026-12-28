<template>
	<ListPanel
		v-if="suggestions.length"
		class="listPanel--selectReviewer mb-8"
		:items="suggestions"
	>
		<template #header>
			<PkpHeader>
				<h3>
					{{ t('editor.submission.findAndSelectReviewerFromSuggestions') }}
				</h3>
			</PkpHeader>
		</template>
		<template #item="{item}">
			<div class="listPanel__itemSummary">
				<div class="listPanel__itemIdentity">
					<div class="listPanel__itemTitle">{{ item.name }}</div>
					<div class="listPanel__itemSubtitle">
						{{ localize(item.affiliation) }}
						<div v-if="item.orcid" class="text-sm-normal">
							<a :href="item.orcid" target="_blank">{{ item.orcid }}</a>
						</div>
						<div
							v-strip-unsafe-html="localize(item.suggestionReason)"
							dir="auto"
							class="semantic-defaults"
						></div>
						<div
							v-if="isAssigned(item)"
							class="listPanel__item--reviewer__notice"
						>
							<Icon icon="Error" class="me-1 h-4 w-4" :inline="true" />
							<span class="align-middle">
								{{ t('reviewer.list.currentlyAssigned') }}
							</span>
						</div>
					</div>
				</div>
				<div class="listPanel__itemActions">
					<PkpButton v-if="canSelect(item)" @click="emit('select', item)">
						<span aria-hidden="true">
							{{ t('editor.submission.selectReviewer') }}
						</span>
						<span class="-screenReader">
							{{ t('common.selectWithName', {name: item.name}) }}
						</span>
					</PkpButton>
				</div>
			</div>
		</template>
	</ListPanel>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpHeader from '@/components/Header/Header.vue';
import Icon from '@/components/Icon/Icon.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

const props = defineProps({
	submissionId: {type: Number, required: true},
	reviewRoundId: {type: Number, required: true},
	/** May the user make a reviewer of somebody who is none? */
	canCreateReviewer: {type: Boolean, required: true},
});
const emit = defineEmits(['select']);

const {t, localize} = useLocalize();

const {data, fetch} = useFetch(
	useUrl(`submissions/${props.submissionId}/reviewerSuggestions`).apiUrl,
	{onError: ({status}) => status === 403},
);
fetch();

/** Whoever came on to the round in another way */
const isAssigned = ({outcome}) =>
	!!outcome.account?.reviewRoundIds.includes(props.reviewRoundId);
const canSelect = (suggestion) =>
	!isAssigned(suggestion) &&
	(props.canCreateReviewer || suggestion.outcome.account?.isReviewer);

/** Those that no editor has followed yet */
const suggestions = computed(() =>
	(data.value?.data ?? []).filter(
		({outcome}) => outcome && !outcome.approvedAt,
	),
);
</script>
