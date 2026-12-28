<template>
	<TableCell>
		<span v-if="item.kind === 'email'">
			{{ t('submission.event.emailSent', {subject: item.text}) }}
		</span>
		<span v-else>{{ item.text }}</span>
		<Badge v-if="item.failedAt" class="ms-2" color-variant="negative-bg">
			{{ t('submission.event.emailFailed') }}
		</Badge>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({item: {type: Object, required: true}});

const {t} = useLocalize();
</script>
