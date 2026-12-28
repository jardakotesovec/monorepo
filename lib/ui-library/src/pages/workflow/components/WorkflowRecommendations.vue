<template>
	<div v-if="labels.length" class="w-full border border-light">
		<h3 class="p-4 uppercase text-heading">
			{{ t('editor.submission.recommendation') }}
		</h3>
		<p class="border-t border-light p-4 text-lg-normal text-default">
			{{ labels.join(t('common.commaListSeparator')) }}
		</p>
	</div>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import {useRecommendations} from '../composables/useRecommendations';

/** What the editors who do not decide themselves have recommended for this round. */
const props = defineProps({
	submission: {type: Object, required: true},
	reviewRound: {type: Object, required: true},
});

const {t} = useLocalize();
const {labels} = useRecommendations(props);
</script>
