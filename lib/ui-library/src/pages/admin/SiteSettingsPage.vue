<template>
	<SettingsPage
		v-if="journals"
		name="site"
		:title="t('admin.siteSettings')"
		:get-tabs="getTabs"
	>
		<template #notice><SystemNotices /></template>
	</SettingsPage>
	<template v-else>
		<h1 class="app__pageHeading">{{ t('admin.siteSettings') }}</h1>
		<Spinner v-if="isLoading" />
	</template>
</template>

<script setup>
import {ref} from 'vue';
import {useRouter} from 'vue-router';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {fetchAllJournals} from '@/managers/HostedJournalManager/fetchAllJournals.js';
import SettingsPage from '../settings/SettingsPage.vue';
import {getSiteTabs} from './siteTabs.js';
import SystemNotices from './SystemNotices.vue';

const {t} = useLocalize();
const router = useRouter();

/** Which tabs there are depends on the journals. */
const journals = ref(null);
const isLoading = ref(true);
fetchAllJournals().then((all) => {
	journals.value = all;
	isLoading.value = false;
});

function getTabs() {
	return getSiteTabs({
		journals: journals.value,
		hostedContextsUrl: router.resolve({name: 'contexts'}).href,
		// "…/site", without the slash at the end that the addresses below it need.
		siteApiUrl: useUrl('').apiUrl.value.replace(/\/$/, ''),
	});
}
</script>
