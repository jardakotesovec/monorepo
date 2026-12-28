<template>
	<div class="flex items-center" role="status">
		<Icon
			:icon="isFinished ? 'Complete' : 'InProgress'"
			class="h-auto w-12 shrink-0"
			:inline="true"
		/>
		<div>
			<strong class="text-lg-semibold">{{ text.title }}</strong>
			<p class="text-lg-normal">{{ text.description }}</p>
		</div>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

/** See getLookupProgress() */
const props = defineProps({
	total: {type: Number, required: true},
	processed: {type: Number, required: true},
	failed: {type: Number, required: true},
	isFinished: {type: Boolean, required: true},
});

const {t} = useLocalize();
const text = computed(() => {
	const {total, processed, failed} = props;
	if (!props.isFinished) {
		return {
			title: t('submission.citations.structured.processing.title', {
				processed: processed + failed,
				total,
			}),
			description: t('submission.citations.structured.processing.description'),
		};
	}
	return failed
		? {
				title: t(
					'submission.citations.structured.processedWithFailures.title',
					{processed, total, failed},
				),
				description: t(
					'submission.citations.structured.processedWithFailures.description',
				),
			}
		: {
				title: t('submission.citations.structured.processed.title', {total}),
				description: t('submission.citations.structured.processed.description'),
			};
});
</script>
