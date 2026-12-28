<template>
	<TableCell>
		<div class="-ms-3 flex flex-col">
			<PkpButton
				v-for="action in requestStore.getAuthorItemPrimaryActions({author})"
				:key="action.name"
				is-link
				@click="requestStore[action.name]({author})"
			>
				{{ action.label }}
			</PkpButton>
		</div>
	</TableCell>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useAuthorResponseRequestManagerStore} from './authorResponseRequestManagerStore';

defineProps({author: {type: Object, required: true}});

const requestStore = useAuthorResponseRequestManagerStore();
</script>
