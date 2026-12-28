<template>
	<h1 class="app__pageHeading">{{ t('navigation.tools.jobs.failed') }}</h1>
	<FailedJobManager />
</template>

<script setup>
import FailedJobManager from '@/managers/FailedJobManager/FailedJobManager.vue';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();
</script>
