<template>
	<TableCell>
		<DropdownActions
			v-if="itemActions.length"
			:actions="itemActions"
			:label="t('userAccess.actionsFor', {name: localize(userGroup.name)})"
			button-variant="ellipsis"
			direction="left"
			@action="(actionName) => store[actionName]({userGroup})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserGroupManagerStore} from './userGroupManagerStore.js';

const props = defineProps({userGroup: {type: Object, required: true}});

const {t, localize} = useLocalize();
const store = useUserGroupManagerStore();
const itemActions = computed(() =>
	store.getItemActions({userGroup: props.userGroup}),
);
</script>
