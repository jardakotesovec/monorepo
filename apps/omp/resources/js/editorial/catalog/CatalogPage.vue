<template>
	<h1 class="app__pageHeading">{{ t('catalog.manage') }}</h1>
	<CatalogManager />
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import CatalogManager from './CatalogManager.vue';

const {t} = useLocalize();
</script>
