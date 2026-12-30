<template>
	<SettingsPage
		name="context"
		:title="t('manager.setup')"
		:get-tabs="getContextTabs"
	/>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import SettingsPage from './SettingsPage.vue';
import {getContextTabs} from './context/contextTabs.js';

const {t} = useLocalize();
</script>
