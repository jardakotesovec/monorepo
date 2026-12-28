<template>
	<WizardReviewList
		v-slot="{item: suggestion}"
		:items="store.reviewerSuggestions"
		property="reviewerSuggestions"
		:empty-text="t('submission.wizard.noReviewerSuggestions')"
	>
		<span class="min-w-0">
			{{ suggestion.name }}
			<span class="block">{{ suggestion.email }}</span>
		</span>
		<Badge>{{ localize(suggestion.affiliation) }}</Badge>
	</WizardReviewList>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import {useLocalize} from '@/composables/useLocalize';
import WizardReviewList from './WizardReviewList.vue';
import {useWizardReviewStore} from './wizardReviewStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const store = useWizardReviewStore(props);
</script>
