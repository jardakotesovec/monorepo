<template>
	<MultilingualProgress
		v-if="field.hasLanguages"
		:id="field.progressId"
		:count="field.completedLanguageCount"
		:total="field.languageCount"
	/>
</template>

<script setup>
import MultilingualProgress from '@/components/MultilingualProgress/MultilingualProgress.vue';

/** In how many languages a field has a value */
defineProps({
	/** From `useField()` */
	field: {type: Object, required: true},
});
</script>
