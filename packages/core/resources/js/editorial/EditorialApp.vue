<template>
	<div class="app">
		<PkpAnnouncer class="sr-only" />
		<ModalManager />
		<EditorialHeader :config="config" />
		<div class="app__body">
			<EditorialMenu v-if="items.length" :items="items" />
			<main id="app-main" class="app__main" tabindex="-1">
				<div :class="`app__page app__page--${route.meta.width ?? 'normal'}`">
					<ConfirmAccessPage v-if="mustConfirmPassword" />
					<NotFoundPage v-else-if="!isThere" />
					<NoAccessPage v-else-if="!isAllowed" />
					<RouterView v-else />
				</div>
			</main>
		</div>
		<EditorialToasts />
		<SpinnerFullScreen />
	</div>
</template>

<script setup>
import {computed, onMounted, watch} from 'vue';
import {storeToRefs} from 'pinia';
import {RouterView, useRoute, useRouter} from 'vue-router';
import PkpAnnouncer from '@/components/Announcer/Announcer.vue';
import ModalManager from '@/components/Modal/ModalManager.vue';
import SpinnerFullScreen from '@/components/Spinner/SpinnerFullScreen.vue';
import {useNotify} from '@/composables/useNotify';
import {useSessionStore} from '@/stores/sessionStore';
import {useSubmissionViewsStore} from '@/stores/submissionViewsStore';
import {t} from '@/utils/i18n';
import ConfirmAccessPage from './ConfirmAccessPage.vue';
import EditorialHeader from './EditorialHeader.vue';
import EditorialMenu from './EditorialMenu.vue';
import EditorialToasts from './EditorialToasts.vue';
import NoAccessPage from './NoAccessPage.vue';
import NotFoundPage from './NotFoundPage.vue';
import {isPageFor, isPageThere} from './access.js';
import {getSubmissionLists} from './menu.js';
import {useMenuStore} from './menuStore.js';

const props = defineProps({
	config: {type: Object, required: true},
	/** `getMenuItems` and `getSiteMenuItems` of the application */
	menus: {type: Object, required: true},
	/** Pages that plugins have added, see plugins/registry.js. */
	pluginPages: {type: Array, default: () => []},
	/** Titles of plugins whose scripts did not load. */
	failedPlugins: {type: Array, default: () => []},
});

const session = useSessionStore();
const route = useRoute();
const submissionViews = useSubmissionViewsStore();
const {items} = storeToRefs(
	useMenuStore({menus: props.menus, pluginPages: props.pluginPages}),
);
const mustConfirmPassword = computed(
	() => !session.context && session.user.mustConfirmPassword,
);
const isThere = computed(() => isPageThere(session, route.meta.requires));
const isAllowed = computed(() => isPageFor(session, route.meta.requires));

// The menu shows how many submissions there are in each view.
watch(
	() => session.context && getSubmissionLists(session),
	(lists) => lists?.forEach(submissionViews.load),
	{immediate: true},
);

const {notify} = useNotify();
onMounted(() => {
	props.failedPlugins.forEach((title) =>
		notify(t('common.pluginNotLoaded', {title}), 'warning'),
	);
	Object.entries(props.config.notices).forEach(([type, message]) =>
		notify(message, type),
	);
});

useRouter().afterEach((to) => {
	const {title: ofPage, requires} = to.meta;
	const key = isPageThere(session, requires)
		? ofPage
		: 'api.404.endpointNotFound';
	const title = key ? t(key) : '';
	const owner = session.owner.name || t('common.software');
	document.title = [title, owner].filter(Boolean).join(' | ');
});
</script>
