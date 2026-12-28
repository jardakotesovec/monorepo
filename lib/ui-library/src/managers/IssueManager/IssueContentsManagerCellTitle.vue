<template>
	<TableCell is-row-header>
		<span v-strip-unsafe-html="item.title" dir="auto"></span>
		<div v-if="item.authorsShort" class="text-sm-normal text-secondary">
			{{ item.authorsShort }}
		</div>
		<Badge v-if="item.status !== 'published'" size-variant="compact">
			{{ t('publication.status.scheduled') }}
		</Badge>
	</TableCell>
</template>

<script setup>
import Badge from '@/components/Badge/Badge.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** An article of the contents of an issue */
	item: {type: Object, required: true},
});

const {t} = useLocalize();
</script>
