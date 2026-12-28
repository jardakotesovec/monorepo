<template>
	<TableCell is-row-header>
		<div class="flex flex-wrap items-center gap-2">
			<button
				type="button"
				class="text-start text-primary hover:underline"
				@click="emit('action', 'issueEdit')"
			>
				{{ item.identification }}
			</button>
			<Badge
				v-if="item.isCurrent"
				color-variant="success-bg"
				size-variant="compact"
			>
				{{ t('editor.issues.currentIssue') }}
			</Badge>
		</div>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** An issue from the API */
	item: {type: Object, required: true},
});
const emit = defineEmits(['action']);

const {t} = useLocalize();
</script>
