<template>
	<header class="mb-4 flex flex-wrap items-center gap-3">
		<h1 class="me-auto text-4xl-bold text-heading">{{ title }}</h1>
		<StatisticsDateRange :period="period" />
		<PkpButton
			v-if="filters?.filters.length"
			:is-active="filters.isOpen"
			:aria-expanded="filters.isOpen"
			:aria-controls="filterId"
			@click="filters.toggle()"
		>
			<Icon icon="Filter" class="h-4 w-4" :inline="true" />
			{{ t('common.filter') }}
		</PkpButton>
	</header>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import StatisticsDateRange from './StatisticsDateRange.vue';

/** The title of a page of statistics, with the choice of the days and the button of the filters */
defineProps({
	title: {type: String, required: true},
	/** From useStatisticsPeriod() */
	period: {type: Object, required: true},
	/** From useSubmissionFilters() */
	filters: {type: Object, default: null},
	/** The id of StatisticsFilters */
	filterId: {type: String, default: null},
});

const {t} = useLocalize();
</script>
