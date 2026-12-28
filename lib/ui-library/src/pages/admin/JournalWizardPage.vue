<template>
	<SettingsPage
		v-if="isReady"
		name="journalWizard"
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
import {getJournalApiUrl} from '@/managers/HostedJournalManager/journalUrls.js';
import SettingsPage from '../settings/SettingsPage.vue';
import {getWizardTabs} from './wizardTabs.js';

/**
 * What an administrator sets up in a new journal. It is a page of the journal
 * and not of the administration, because most of it are settings of the journal.
 */
const {t} = useLocalize();
const session = useSessionStore();
const isReady = ref(false);

const {data, fetch} = useFetch(getJournalApiUrl(session.journal.path));
fetch().then(() => (isReady.value = !!data.value));

function getTabs() {
	return getWizardTabs({journal: data.value.data, session});
}
</script>
