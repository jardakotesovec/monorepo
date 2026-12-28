<template>
	<TableCell>
		<DropdownActions
			v-if="actions.length"
			:label="t('userAccess.actionsFor', {name: author.name})"
			button-variant="ellipsis"
			:actions="actions"
			@action="(action) => requestStore[action]({author})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useAuthorResponseRequestManagerStore} from './authorResponseRequestManagerStore';

const props = defineProps({author: {type: Object, required: true}});

const {t} = useLocalize();
const requestStore = useAuthorResponseRequestManagerStore();
const actions = computed(() =>
	requestStore.getAuthorItemActions({author: props.author}),
);
</script>
