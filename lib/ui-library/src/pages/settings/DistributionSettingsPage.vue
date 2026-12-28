<template>
	<SettingsPage
		name="distribution"
		:title="t('manager.distribution.title')"
		:get-tabs="() => getDistributionTabs({hasStatistics})"
	/>
</template>

<script setup>
import {computed} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import SettingsPage from './SettingsPage.vue';
import {getDistributionTabs} from './distribution/distributionTabs.js';

const {t} = useLocalize();

/** The site decides what is collected. Often nothing is left for the journal to choose. */
const {data, fetch} = useFetch(useUrl('settings/statistics').apiUrl);
fetch();
const hasStatistics = computed(() => {
	const settings = data.value?.data;

	return (
		!!settings &&
		(settings.availableGeoLevels.length > 1 ||
			settings.hasInstitutionStatistics ||
			settings.hasPublicSushiApi)
	);
});
</script>
