<template>
	<TableCell>
		<DropdownActions
			:actions="itemActions"
			:label="t('userAccess.actionsFor', {name: user.name})"
			button-variant="ellipsis"
			direction="left"
			@action="(actionName) => store[actionName]({user})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserAccessManagerStore} from './userAccessManagerStore.js';

const props = defineProps({user: {type: Object, required: true}});

const {t} = useLocalize();
const store = useUserAccessManagerStore();
const itemActions = computed(() => store.getItemActions({user: props.user}));
</script>
