<template>
	<h1 class="app__pageHeading">{{ t('stats.userStatistics') }}</h1>
	<ItemTable
		:label="t('manager.statistics.statistics.registeredUsers')"
		:items="rows"
		:columns="[
			{header: t('common.name'), props: {getText: ({name}) => name}},
			{
				header: t('stats.total'),
				props: {getText: ({count}) => String(count)},
			},
		]"
		:is-loading="isLoading"
	>
		<template v-if="userReport" #top-controls>
			<PkpButton @click="openReport(userReport)">
				{{ t('common.export') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useReports} from './useReports.js';

const {t} = useLocalize();
const {reports, openReport} = useReports();
/** Only for those who may see the addresses of all users */
const userReport = computed(() =>
	reports.value.find(({name}) => name === 'users'),
);

const {data, isLoading, fetch} = useFetch(useUrl('statistics/users').apiUrl);
fetch();

const names = {
	manager: t('user.role.manager'),
	sectionEditor: t('user.role.subEditor'),
	reviewer: t('user.role.reviewer'),
	assistant: t('user.role.assistant'),
	author: t('user.role.author'),
	reader: t('user.role.reader'),
	subscriptionManager: t('user.role.subscriptionManager'),
};
const rows = computed(() => {
	if (!data.value) {
		return [];
	}
	const {total, roles} = data.value.data;
	return [
		{id: 'total', name: t('stats.allUsers'), count: total},
		...roles.map(({role, count}) => ({id: role, name: names[role], count})),
	];
});
</script>
