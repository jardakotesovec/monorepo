<template>
	<DateRange
		:start-date="period.range.startDate"
		:start-date-min="FIRST_DAY"
		:end-date="period.range.endDate"
		:end-date-max="period.ranges[0].endDate"
		:options="period.ranges"
		@set-range="period.setRange"
	/>
</template>

<script setup>
import DateRange from '@/components/DateRange/DateRange.vue';
import {FIRST_DAY} from './statisticsPeriod.js';

defineProps({
	/** From useStatisticsPeriod() */
	period: {type: Object, required: true},
});
</script>
