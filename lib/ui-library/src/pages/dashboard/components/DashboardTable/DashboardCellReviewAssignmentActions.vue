<template>
	<TableCell>
		<PkpButton
			v-if="label"
			class="-ms-3"
			:aria-describedby="`submission-title-${item.id}`"
			is-link
			@click="store.openReview(item)"
		>
			{{ label }}
		</PkpButton>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useDashboardPageStore} from '../../dashboardPageStore';

const props = defineProps({item: {type: Object, required: true}});

const store = useDashboardPageStore();
const label = computed(() =>
	store.getReviewAssignmentAction({reviewAssignment: props.item}),
);
</script>
