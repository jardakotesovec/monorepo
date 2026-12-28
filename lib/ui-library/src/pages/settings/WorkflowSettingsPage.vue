<template>
	<SettingsPage
		name="workflow"
		:title="t('manager.workflow.title')"
		:get-tabs="getWorkflowTabs"
	/>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import SettingsPage from './SettingsPage.vue';
import {getWorkflowTabs} from './workflow/workflowTabs.js';

const {t} = useLocalize();
</script>
