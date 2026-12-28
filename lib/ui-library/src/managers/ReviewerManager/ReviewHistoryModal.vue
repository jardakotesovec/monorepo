<template>
	<SideModalBody>
		<template #title>{{ t('submission.history') }}</template>
		<template #description>
			{{ getReviewerName(reviewAssignment, t) }}
		</template>
		<SideModalLayoutBasic>
			<PkpTable :aria-label="t('submission.history')">
				<TableHeader>
					<TableColumn>{{ t('common.event') }}</TableColumn>
					<TableColumn>{{ t('common.date') }}</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow v-for="{label, date} in history" :key="label">
						<TableCell is-row-header>{{ label }}</TableCell>
						<TableCell>{{ formatShortDateTime(date) }}</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<dl class="mt-4 text-base-normal">
				<div v-for="{label, date} in dueDates" :key="label" class="mt-1">
					<dt class="inline font-bold">{{ t('semicolon', {label}) }}</dt>
					<dd class="ms-1 inline">{{ formatShortDate(date) }}</dd>
				</div>
			</dl>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {getReviewHistory} from './reviewHistory';
import {getReviewerName} from './reviewerName';

const props = defineProps({reviewAssignment: {type: Object, required: true}});

const {t} = useLocalize();
const {formatShortDate, formatShortDateTime} = useDate();

const history = getReviewHistory(props.reviewAssignment, t);
const dueDates = [
	{
		label: t('submission.task.responseDueDate'),
		date: props.reviewAssignment.responseDueDate,
	},
	{
		label: t('editor.review.reviewDueDate'),
		date: props.reviewAssignment.dueDate,
	},
].filter(({date}) => date);
</script>
