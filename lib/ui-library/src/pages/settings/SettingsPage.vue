<template>
	<h1 class="app__pageHeading">{{ title }}</h1>
	<slot name="notice" />
	<Notification
		v-if="
			isAboutSubmissions &&
			session.context &&
			!session.context.features.submissions
		"
		class="mb-8"
	>
		<span
			v-strip-unsafe-html="t('manager.setup.disableSubmissions.notAccepting')"
		></span>
	</Notification>
	<SettingsTabs :tabs="settingsPageStore.tabs" :label="title" />
</template>

<script setup>
import Notification from '@/components/Notification/Notification.vue';
import {useSessionStore} from '@/stores/sessionStore';
import {useLocalize} from '@/composables/useLocalize';
import SettingsTabs from './SettingsTabs.vue';
import {useSettingsPageStore} from './settingsPageStore.js';

const props = defineProps({
	/** The last part of the name of the store, for plugins: `settingsPage_workflow` */
	name: {type: String, required: true},
	title: {type: String, required: true},
	/** Whether the page says so if the context does not accept submissions */
	isAboutSubmissions: {type: Boolean, default: true},
	/** Returns the tabs, see SettingsTabs */
	getTabs: {type: Function, required: true},
});

const {t} = useLocalize();
const session = useSessionStore();
const settingsPageStore = useSettingsPageStore(props, props.name);
</script>
