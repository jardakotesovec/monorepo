<template>
	<div class="flex items-center">
		<span class="text-lg-bold">
			{{ t('semicolon', {label: t('common.status')}) }}
		</span>
		<span
			class="ms-2 h-[1em] w-[1em] rounded-full"
			:class="status.color"
			aria-hidden="true"
		/>
		<span class="ms-1 text-base-normal">{{ status.label }}</span>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = useLocalize();

const status = computed(() => {
	switch (props.publication.status) {
		case 'published':
			return {
				label: t('publication.status.published'),
				color: 'bg-stage-published',
			};
		case 'scheduled':
			return {
				label: t('publication.status.scheduled'),
				color: 'bg-stage-scheduled-for-publishing',
			};
		default:
			return {
				label:
					props.publication.id === props.submission.currentPublication?.id
						? t('publication.status.unscheduled')
						: t('publication.status.unpublished'),
				color: 'bg-stage-declined',
			};
	}
});
</script>
