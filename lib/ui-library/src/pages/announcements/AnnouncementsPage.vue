<template>
	<h1 class="app__pageHeading">{{ t('manager.announcements') }}</h1>
	<SettingsTabs :tabs="tabs" :label="t('manager.announcements')" />
</template>

<script setup>
import AnnouncementManager from '@/managers/AnnouncementManager/AnnouncementManager.vue';
import AnnouncementTypeManager from '@/managers/AnnouncementTypeManager/AnnouncementTypeManager.vue';
import {useDataChangedProvider} from '@/composables/useDataChangedProvider';
import {useLocalize} from '@/composables/useLocalize';
import SettingsTabs from '@/pages/settings/SettingsTabs.vue';

const {t} = useLocalize();
useDataChangedProvider();

const tabs = [
	{
		id: 'announcements',
		label: t('manager.announcements'),
		component: AnnouncementManager,
	},
	{
		id: 'types',
		label: t('manager.announcementTypes'),
		component: AnnouncementTypeManager,
	},
];
</script>
