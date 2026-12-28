<template>
	<h1 class="app__pageHeading">{{ t('admin.hostedContexts') }}</h1>
	<SystemNotices />
	<HostedJournalManager />
</template>

<script setup>
import HostedJournalManager from '@/managers/HostedJournalManager/HostedJournalManager.vue';
import {useLocalize} from '@/composables/useLocalize';
import SystemNotices from './SystemNotices.vue';

const {t} = useLocalize();
</script>
