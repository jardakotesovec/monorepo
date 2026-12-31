<template>
	<SettingsPage
		name="site"
		:title="t('admin.siteSettings')"
		:get-tabs="getTabs"
	>
		<template #notice><SystemNotices /></template>
	</SettingsPage>
</template>

<script setup>
import {useRouter} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';
import SettingsPage from '../settings/SettingsPage.vue';
import {getSiteTabs} from './siteTabs.js';
import SystemNotices from './SystemNotices.vue';

const {t} = useLocalize();
const router = useRouter();
const session = useSessionStore();

/** Which tabs there are depends on the contexts. An administrator has all of them in the session. */
function getTabs() {
	return getSiteTabs({
		contexts: session.contexts,
		hostedContextsUrl: router.resolve({name: 'contexts'}).href,
		// "…/site", without the slash at the end that the addresses below it need.
		siteApiUrl: useUrl('').apiUrl.value.replace(/\/$/, ''),
	});
}
</script>
