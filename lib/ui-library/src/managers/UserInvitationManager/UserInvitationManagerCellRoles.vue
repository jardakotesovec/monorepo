<template>
	<TableCell>
		<div v-for="role in invitation.roles" :key="role.userGroupId">
			{{ localize(role.name) }}
		</div>
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({invitation: {type: Object, required: true}});

const {localize} = useLocalize();
</script>
