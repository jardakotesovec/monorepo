<template>
	<TableCell is-row-header>
		<span dir="auto" class="font-bold">{{ item.title }}</span>
		<span class="ms-2 text-sm-normal text-secondary">{{ item.version }}</span>
		<p v-if="item.description" class="mt-1 font-normal">
			{{ item.description }}
		</p>
		<p v-if="item.isSiteWide" class="mt-1 font-normal text-secondary">
			{{ t('manager.plugins.sitePlugin') }}
		</p>
		<p v-if="item.isBroken" class="mt-1 font-normal text-negative">
			{{ t('manager.plugins.broken') }}
		</p>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** A plugin from the API */
	item: {type: Object, required: true},
});

const {t} = useLocalize();
</script>
