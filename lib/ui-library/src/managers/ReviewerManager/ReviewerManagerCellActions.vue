<template>
	<TableCell>
		<DropdownActions
			:label="t('userAccess.actionsFor', {name})"
			button-variant="ellipsis"
			:actions="reviewerManagerStore.getItemActions({reviewAssignment})"
			@action="(action) => reviewerManagerStore[action]({reviewAssignment})"
		/>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewerManagerStore} from './reviewerManagerStore';
import {getReviewerName} from './reviewerName';

const props = defineProps({reviewAssignment: {type: Object, required: true}});

const {t} = useLocalize();
const reviewerManagerStore = useReviewerManagerStore();
const name = computed(() => getReviewerName(props.reviewAssignment, t));
</script>
