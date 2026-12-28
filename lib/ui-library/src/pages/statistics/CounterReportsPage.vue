<template>
	<h1 class="app__pageHeading">
		{{ t('manager.statistics.counterR5Reports') }}
	</h1>
	<p
		v-strip-unsafe-html="t('manager.statistics.counterR5Reports.description')"
		class="mb-4 text-base-normal"
	></p>
	<Notification v-if="available && !available.startDate" type="warning">
		{{ t('manager.statistics.counterR5Reports.usageNotPossible') }}
	</Notification>
	<ReportList
		v-else
		:title="t('manager.statistics.counterR5Reports')"
		:items="items"
		:is-loading="isLoading"
		@open="openReport"
	/>
</template>

<script setup>
import {computed} from 'vue';
import Notification from '@/components/Notification/Notification.vue';
import {useDownload} from '@/composables/useDownload';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {buildCounterReportForm} from './counterReportForm.js';
import ReportList from './ReportList.vue';

const {t} = useLocalize();
const {openForm} = useFormModal();
const {submitDownload} = useDownload();
const {data, isLoading, fetch} = useFetch(useUrl('statistics/counter').apiUrl);
fetch();

const available = computed(() => data.value?.data);
const items = computed(() =>
	(available.value?.reports ?? []).map((report) => ({
		...report,
		title: `${report.title} (${report.id})`,
	})),
);

function openReport(report) {
	openForm({
		id: 'counterReport',
		title: report.title,
		description: report.description,
		message: null,
		build: (form) =>
			buildCounterReportForm(form, {
				report,
				available: available.value,
				submitDownload,
			}),
	});
}
</script>
