<template>
	<h1 class="app__pageHeading">{{ t('user.profile') }}</h1>
	<Notification v-if="store.profile?.firstRoleDate" class="mb-8">
		<h2 class="text-xl-bold">
			{{
				t('user.futureRole.notification.message', {
					roleStartDate: formatShortDate(store.profile.firstRoleDate),
				})
			}}
		</h2>
		<p>{{ t('user.futureRole.notification.description') }}</p>
	</Notification>
	<SettingsTabs
		v-if="store.profile"
		:tabs="store.tabs"
		:label="t('user.profile')"
	/>
	<Spinner v-else />
	<p
		v-if="journal.privacyUrl"
		v-strip-unsafe-html="
			t('user.privacyLink', {privacyUrl: journal.privacyUrl})
		"
		class="mt-8 text-base-normal"
	></p>
</template>

<script setup>
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import SettingsTabs from '@/pages/settings/SettingsTabs.vue';
import {useSessionStore} from '@/stores/sessionStore';
import {useProfilePageStore} from './profilePageStore.js';

const {t} = useLocalize();
const {formatShortDate} = useDate();
const {context: journal} = useSessionStore();
const store = useProfilePageStore();

// The tabs keep what was typed, so only leaving the page loses something.
useLeaveGuard(() => store.changedForms.size > 0);
</script>
