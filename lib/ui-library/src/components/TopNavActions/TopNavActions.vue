<template>
	<div class="flex h-full whitespace-nowrap">
		<a
			v-if="helpUrl"
			:href="helpUrl"
			target="_blank"
			rel="noopener"
			class="app__topNavAction flex h-full items-center p-2"
		>
			<Icon icon="HelpTopNav" class="h-7 w-7" />
			<span class="-screenReader">{{ t('help.help') }}</span>
		</a>
		<button
			type="button"
			class="app__topNavAction flex h-full items-center border-none p-2"
			:disabled="notificationStore.isCenterOpen"
			@click="openNotifications"
		>
			<Icon icon="Notifications" class="h-7 w-7" />
			<span class="-screenReader">{{ t('common.tasks') }}</span>
			<span
				v-if="notificationStore.unread && !notificationStore.isCenterOpen"
				class="absolute end-1 top-2 rounded-[2px] bg-negative p-[2px] text-lg-normal leading-none text-on-dark shadow"
			>
				{{ notificationStore.unread }}
				<span class="-screenReader">{{ t('notification.unread') }}</span>
			</span>
		</button>
		<!-- The key: closed again on the next page, but not when the first one is there -->
		<Dropdown :key="openPage.path" class="app-user-nav flex h-full">
			<template #button>
				<InitialsAvatar
					:initials="impersonator?.initials ?? session.user.initials"
					:is-secondary="true"
					:is-disabled="!!impersonator"
				/>
				<InitialsAvatar
					v-if="impersonator"
					:initials="session.user.initials"
					class="absolute end-1 top-1 h-6 w-6 rounded-full shadow"
					:is-warnable="true"
					:shrink="true"
				/>
				<span class="-screenReader">
					{{
						impersonator
							? t('manager.people.signedInAs', {
									username: session.user.username,
								})
							: session.user.username
					}}
				</span>
			</template>
			<nav
				:aria-label="t('common.navigation.user')"
				class="min-w-52 max-w-[20em]"
			>
				<div
					v-if="session.owner.locales.length > 1"
					class="border-b border-light p-2"
				>
					<div class="text-base-bold text-secondary">
						{{ t('common.changeLanguage') }}
					</div>
					<ul>
						<li v-for="locale in session.owner.locales" :key="locale.code">
							<a
								:href="urlIn(locale.code)"
								:hreflang="toLanguageTag(locale.code)"
								:lang="toLanguageTag(locale.code)"
								:aria-current="locale.code === currentLocale || undefined"
								:class="linkStyle"
							>
								<Icon
									v-if="locale.code === currentLocale"
									icon="Complete"
									class="h-5 w-5"
									:inline="true"
								/>
								{{ locale.name }}
							</a>
						</li>
					</ul>
				</div>
				<div class="p-2">
					<p v-if="impersonator" class="px-2 text-base-normal text-secondary">
						{{
							t('manager.people.signedInAs', {
								username: session.user.username,
							})
						}}
					</p>
					<ul>
						<li>
							<a :href="profileUrl" :class="linkStyle" @click="openProfile">
								{{ t('user.profile.editProfile') }}
							</a>
						</li>
						<li>
							<button
								v-if="impersonator"
								type="button"
								:class="linkStyle"
								@click="stopImpersonation(route.query.workflowSubmissionId)"
							>
								{{
									t('user.logOutAs', {
										username: session.user.username,
									})
								}}
							</button>
							<form v-else :action="logoutUrl" method="post">
								<input type="hidden" name="_token" :value="csrfToken" />
								<button type="submit" :class="linkStyle">
									{{ t('user.logOut') }}
								</button>
							</form>
						</li>
					</ul>
				</div>
			</nav>
		</Dropdown>
	</div>
</template>

<script setup>
import {useRoute, useRouter} from 'vue-router';
import Dropdown from '@/components/Dropdown/Dropdown.vue';
import Icon from '@/components/Icon/Icon.vue';
import InitialsAvatar from '@/components/InitialsAvatar/InitialsAvatar.vue';
import NotificationCenterModal from '@/components/NotificationCenter/NotificationCenterModal.vue';
import {useApp} from '@/composables/useApp';
import {getCSRFToken} from '@/composables/useFetch';
import {useImpersonation} from '@/composables/useImpersonation';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useOpenPage} from '@/composables/useOpenPage';
import {useUrl} from '@/composables/useUrl';
import {useNotificationStore} from '@/stores/notificationStore';
import {useSessionStore} from '@/stores/sessionStore';
import {toLanguageTag} from '@/utils/i18n';

const {t} = useLocalize();
const {openSideModal} = useModal();
const session = useSessionStore();
const notificationStore = useNotificationStore();
const route = useRoute();
const openPage = useOpenPage();
const router = useRouter();
const {currentLocale, languageUrl, logoutUrl} = pkp.context;
const helpUrl = useApp().getHelpUrl();
const csrfToken = getCSRFToken();
const {impersonator, stopImpersonation} = useImpersonation();
const linkStyle =
	'block w-full truncate rounded border border-transparent px-2 py-1 text-start leading-6 text-primary hover:border-primary';

/** The page that is open now, in another language. */
function urlIn(locale) {
	return `${languageUrl}/${locale}${openPage.value.fullPath}`;
}

function openNotifications() {
	notificationStore.isCenterOpen = true;
	openSideModal(
		NotificationCenterModal,
		{},
		{onClose: () => (notificationStore.isCenterOpen = false)},
	);
}

const {pageUrl: profileUrl} = useUrl('user/profile');

/** A side panel may have changes that were not saved, so the browser opens the page anew and asks. */
function openProfile(event) {
	const isInPanel = !!event.target.closest('[role=dialog]');
	// It belongs to a journal: from the administration the server leads to one.
	if (!router.hasRoute('profile')) {
		return;
	}
	if (!isInPanel && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
		event.preventDefault();
		router.push({name: 'profile'});
	}
}
</script>

<style>
.app__topNavAction,
.app-user-nav > button {
	@apply relative bg-transparent leading-8 !text-on-dark outline-none;
	@apply hover:-translate-y-1 hover:shadow-[0_0.25rem_#fff];
	@apply focus:-translate-y-1 focus:shadow-[0_0.25rem_#fff] focus:outline-none;
}

.app__topNavAction:disabled {
	@apply translate-y-0 !text-disabled;
	box-shadow: none;
}

.app-user-nav > button {
	@apply h-full !rounded-none border-none;
}

.app-user-nav .pkpDropdown__content {
	@apply end-1;
}
</style>
