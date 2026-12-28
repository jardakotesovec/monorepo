<template>
	<h1 class="app__pageHeading">{{ t('plugins.funding.grants') }}</h1>
	<PkpItemTable
		:label="t('plugins.funding.grants')"
		:items="grants"
		:columns="columns"
		:pagination="pagination"
		:is-loading="isLoading"
		:empty-text="t('plugins.funding.grants.empty')"
		@set-page="(page) => (currentPage = page)"
	/>
</template>

<script setup>
import {ref, watch} from 'vue';
import {getGrantColumns} from './grantColumns.js';

const {t} = pkp.modules.useLocalize.useLocalize();

const columns = [
	{
		header: t('common.title'),
		props: {getText: ({submissionTitle}) => submissionTitle},
	},
	...getGrantColumns(),
];

const currentPage = ref(1);
const {
	items: grants,
	pagination,
	isLoading,
	fetch,
} = pkp.modules.useFetchPaginated.useFetchPaginated(
	pkp.modules.useUrl.useUrl('plugins/funding/grants').apiUrl,
	{currentPage, pageSize: 30},
);
watch(currentPage, fetch, {immediate: true});
</script>
