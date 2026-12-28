<template>
	<TableCell>
		{{
			t('userInvitation.status.invited', {
				date: formatShortDate(invitation.sentAt),
			})
		}}
	</TableCell>
</template>

<script setup>
import TableCell from '@/components/Table/TableCell.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

defineProps({invitation: {type: Object, required: true}});

const {t} = useLocalize();
const {formatShortDate} = useDate();
</script>
