<template>
	<TableCell>
		<DropdownActions
			:actions="itemActions"
			:label="t('invitation.management.options')"
			button-variant="ellipsis"
			direction="left"
			@action="(actionName) => store[actionName]({invitation})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserInvitationManagerStore} from './userInvitationManagerStore.js';

const props = defineProps({invitation: {type: Object, required: true}});

const {t} = useLocalize();
const store = useUserInvitationManagerStore();
const itemActions = computed(() =>
	store.getItemActions({invitation: props.invitation}),
);
</script>
