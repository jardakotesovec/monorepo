<template>
	<h1 class="app__pageHeading">{{ t('admin.systemInformation') }}</h1>
	<SystemNotices v-if="system" :system="system" />
	<div v-if="system" class="flex flex-col gap-8">
		<div>
			<h2 class="mb-2 text-xl-bold">
				{{ t('admin.currentVersion') }}: {{ system.version }}
				<template v-if="installedAt">
					({{ formatShortDateTime(installedAt) }})
				</template>
			</h2>
			<p v-if="system.latestVersion && !system.isUpdateAvailable">
				{{ t('admin.version.upToDate') }}
			</p>
			<p v-else-if="!system.latestVersion">
				{{ t('admin.version.latestUnknown') }}
			</p>
		</div>
		<div>
			<ItemTable
				:label="t('admin.versionHistory')"
				item-key="installedAt"
				:items="system.versionHistory"
				:columns="[
					{header: t('admin.version'), props: {getText: (i) => i.version}},
					{
						header: t('admin.dateInstalled'),
						props: {getText: (i) => formatShortDateTime(i.installedAt)},
					},
				]"
			/>
		</div>
		<div v-for="table in tables" :key="table.label">
			<FactsTable
				:label="table.label"
				:name-header="t('admin.systemInfo.settingName')"
				:value-header="t('admin.systemInfo.settingValue')"
				:facts="table.facts"
			/>
		</div>
		<div>
			<ItemTable
				:label="t('admin.schedule')"
				:description="t('admin.schedule.description')"
				item-key="name"
				:items="system.schedule"
				:columns="scheduleColumns"
			/>
		</div>
	</div>
	<Spinner v-else-if="isLoading" />
</template>

<script setup>
import {computed} from 'vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import FactsTable from './FactsTable.vue';
import SystemNotices from './SystemNotices.vue';
import {getSystemTables} from './systemTables.js';

const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const {data, isLoading, fetch} = useFetch(useUrl('system').apiUrl);
fetch();

const system = computed(() => data.value?.data);
/** The newest is the first. */
const installedAt = computed(() => system.value.versionHistory[0]?.installedAt);
const tables = computed(() =>
	getSystemTables(system.value, {formatShortDateTime}),
);

const dateColumn = (header, property) => ({
	header,
	props: {
		getText: ({[property]: date}) => (date ? formatShortDateTime(date) : '—'),
	},
});
const scheduleColumns = [
	{
		header: t('admin.scheduledTask'),
		props: {getText: ({name}) => name},
	},
	dateColumn(t('admin.schedule.nextRun'), 'nextRunAt'),
	dateColumn(t('admin.schedule.lastStart'), 'lastStartedAt'),
	dateColumn(t('admin.schedule.lastEnd'), 'lastFinishedAt'),
	{
		header: t('admin.schedule.lastError'),
		props: {getText: ({lastError}) => lastError ?? '—'},
	},
];
</script>
