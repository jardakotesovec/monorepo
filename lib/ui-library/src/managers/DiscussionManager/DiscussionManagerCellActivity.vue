<template>
	<TableCell class="max-w-[25em]">
		<component
			:is="texts.length > 1 ? 'ol' : 'div'"
			class="my-1 whitespace-normal text-base-normal [overflow-wrap:anywhere]"
			:class="{'list-inside list-decimal': texts.length > 1}"
		>
			<component
				:is="texts.length > 1 ? 'li' : 'p'"
				v-for="text in texts"
				:key="text"
				class="line-clamp-2"
				:title="text"
			>
				{{ text }}
			</component>
		</component>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import TableCell from '@/components/Table/TableCell.vue';
import {getActivityTexts} from './discussions.js';

const props = defineProps({
	/** From the API */
	task: {type: Object, required: true},
});

const texts = computed(() => getActivityTexts(props.task));
</script>
