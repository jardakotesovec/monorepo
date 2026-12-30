<template>
	<h1 class="app__pageHeading">{{ t('admin.hostedContexts') }}</h1>
	<SystemNotices />
	<HostedContextManager />
</template>

<script setup>
import HostedContextManager from '@/managers/HostedContextManager/HostedContextManager.vue';
import {useLocalize} from '@/composables/useLocalize';
import SystemNotices from './SystemNotices.vue';

const {t} = useLocalize();
</script>
