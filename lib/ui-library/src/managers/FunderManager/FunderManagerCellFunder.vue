<template>
	<TableCell :is-row-header="true">
		<div class="text-lg-normal">
			{{ item.displayName }}
			<a v-if="item.ror" :href="item.ror" target="_blank" rel="noopener">
				<Icon icon="ROR" class="w-6" :inline="true" aria-hidden="true" />
				<span class="sr-only">{{ item.ror }}</span>
			</a>
		</div>
		<div v-if="grants" class="text-sm-normal text-secondary">{{ grants }}</div>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({item: {type: Object, required: true}});

const {t} = useLocalize();
const grants = computed(() =>
	props.item.grants
		.map(({grantName, grantNumber, grantDoi}) =>
			[grantName, grantNumber, grantDoi].filter(Boolean).join(' '),
		)
		.filter(Boolean)
		.join(t('common.semicolonListSeparator')),
);
</script>
