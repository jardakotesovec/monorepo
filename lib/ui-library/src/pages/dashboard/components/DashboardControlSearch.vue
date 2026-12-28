<template>
	<Search
		:search-phrase="store.searchPhrase"
		:search-label="searchLabel"
		@search-phrase-changed="store.setSearchPhrase"
	/>
</template>

<script setup>
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../dashboardPageStore';

const {t} = useLocalize();
const store = useDashboardPageStore();

/** Reviewers find nothing by the name of an author, so they are not told to try. */
const searchLabel =
	store.list === 'reviewAssignments'
		? t('editor.submission.searchGlobal')
		: t('editor.submission.search');
</script>
