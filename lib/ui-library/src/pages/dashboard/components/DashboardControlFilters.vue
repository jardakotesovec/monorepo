<template>
	<PkpButton @click="store.openFiltersModal">
		{{ t('common.filter') }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDashboardPageStore} from '../dashboardPageStore';

const {t} = useLocalize();
const store = useDashboardPageStore();
</script>
