<template>
	<h1 class="app__pageHeading">{{ t('navigation.tools.jobs') }}</h1>
	<JobManager />
</template>

<script setup>
import JobManager from '@/managers/JobManager/JobManager.vue';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();
</script>
