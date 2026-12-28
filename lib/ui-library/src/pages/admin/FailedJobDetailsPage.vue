<template>
	<RouterLink
		:to="{name: 'failedJobs'}"
		class="mb-4 inline-flex items-center gap-1"
	>
		<Icon icon="ArrowLeft" class="h-5 w-5 rtl:rotate-180" />
		{{ t('navigation.tools.jobs.failed') }}
	</RouterLink>
	<h1 class="app__pageHeading">
		{{ t('navigation.tools.jobs.failed.details') }}
	</h1>
	<div v-if="job" class="flex flex-col gap-8">
		<div>
			<FactsTable
				:label="job.name"
				:name-header="t('admin.systemInfo.settingName')"
				:value-header="t('admin.systemInfo.settingValue')"
				:facts="facts"
			/>
		</div>
		<div v-if="job.trace.length">
			<h2 class="mb-2 text-xl-bold">{{ t('admin.jobs.failed.trace') }}</h2>
			<ol
				class="font-mono overflow-x-auto border border-light bg-secondary p-4 text-sm-normal"
			>
				<li v-for="call in job.trace" :key="call">{{ call }}</li>
			</ol>
		</div>
	</div>
	<Spinner v-else-if="isLoading" />
</template>

<script setup>
import {computed} from 'vue';
import {RouterLink} from 'vue-router';
import Icon from '@/components/Icon/Icon.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import FactsTable from './FactsTable.vue';

const props = defineProps({jobId: {type: String, required: true}});

const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const {data, isLoading, fetch} = useFetch(
	useUrl(`failedJobs/${props.jobId}`).apiUrl,
);
fetch();

const job = computed(() => data.value?.data);
const facts = computed(() => [
	{name: t('admin.jobs.list.id'), value: job.value.id},
	{name: t('admin.jobs.list.queue'), value: job.value.queue},
	{name: t('admin.jobs.list.connection'), value: job.value.connection},
	{
		name: t('admin.jobs.list.failedAt'),
		value: formatShortDateTime(job.value.failedAt),
	},
	{name: t('admin.jobs.list.exception'), value: job.value.error},
]);
</script>
