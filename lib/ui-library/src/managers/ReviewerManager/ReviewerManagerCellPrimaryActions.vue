<template>
	<TableCell>
		<div class="-ms-3 flex flex-col">
			<PkpButton
				v-for="item in reviewerManagerStore.getItemPrimaryActions({
					reviewAssignment,
				})"
				:key="item.name"
				is-link
				@click="reviewerManagerStore[item.name]({reviewAssignment})"
			>
				{{ item.label }}
				<span class="sr-only">{{ getReviewerName(reviewAssignment, t) }}</span>
			</PkpButton>
		</div>
	</TableCell>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useReviewerManagerStore} from './reviewerManagerStore';
import {getReviewerName} from './reviewerName';

defineProps({reviewAssignment: {type: Object, required: true}});

const {t} = useLocalize();
const reviewerManagerStore = useReviewerManagerStore();
</script>
