<template>
	<TableCell>
		<DropdownActions
			v-if="itemActions.length"
			:label="`${t('common.moreActions')}: ${localize(item.title)}`"
			button-variant="ellipsis"
			:actions="itemActions"
			@action="(name) => emit('action', name)"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useTaskTemplateManagerStore} from './taskTemplateManagerStore.js';

const props = defineProps({item: {type: Object, required: true}});
const emit = defineEmits(['action']);

const {t, localize} = useLocalize();
const taskTemplateManagerStore = useTaskTemplateManagerStore();
const itemActions = computed(() =>
	taskTemplateManagerStore.getItemActions(props.item),
);
</script>
