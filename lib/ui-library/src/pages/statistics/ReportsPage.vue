<template>
	<h1 class="app__pageHeading">{{ t('manager.statistics.reports') }}</h1>
	<p class="mb-4 text-base-normal">
		{{ t('manager.statistics.reports.description') }}
	</p>
	<ReportList
		:title="t('manager.statistics.reports')"
		:items="reports.map((report) => ({id: report.name, ...report}))"
		:is-loading="isLoading"
		@open="openReport"
	/>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import ReportList from './ReportList.vue';
import {useReports} from './useReports.js';

const {t} = useLocalize();
const {reports, isLoading, openReport} = useReports();
</script>
