<template>
	<SettingsPage
		v-if="isReady"
		name="contextWizard"
		:title="t('manager.settings.wizard')"
		:get-tabs="getTabs"
	/>
	<Spinner v-else />
</template>

<script setup>
import {ref} from 'vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {getContextApiUrl} from '@/managers/HostedContextManager/contextUrls.js';
import SettingsPage from '../settings/SettingsPage.vue';
import {getWizardTabs} from './wizardTabs.js';

/**
 * What an administrator sets up in a new context. It is a page of the context
 * and not of the administration, because most of it are settings of the context.
 */
const {t} = useLocalize();
const session = useSessionStore();
const isReady = ref(false);

const {data, fetch} = useFetch(getContextApiUrl(session.context.path));
fetch().then(() => (isReady.value = !!data.value));

function getTabs() {
	return getWizardTabs({context: data.value.data, session});
}
</script>
