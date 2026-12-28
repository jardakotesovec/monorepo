<template>
	<h1 class="app__pageHeading">{{ t('institution.institutions') }}</h1>
	<InstitutionManager />
</template>

<script setup>
import InstitutionManager from '@/managers/InstitutionManager/InstitutionManager.vue';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();
</script>
