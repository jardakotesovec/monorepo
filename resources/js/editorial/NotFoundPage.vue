<template>
	<h1 class="app__pageHeading">{{ t('api.404.endpointNotFound') }}</h1>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();
</script>
