<template>
	<Search
		:search-phrase="store.searchPhrase"
		:search-label="t('userAccess.search')"
		@search-phrase-changed="store.setSearchPhrase"
	/>
</template>

<script setup>
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUserAccessManagerStore} from './userAccessManagerStore.js';

const {t} = useLocalize();
const store = useUserAccessManagerStore();
</script>
