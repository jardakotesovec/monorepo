<template>
	<header class="app__header">
		<SkipLink />
		<Dropdown v-if="otherContexts.length" class="app__headerAction">
			<template #button>
				<Icon icon="Sitemap" class="h-7 w-7" />
				<span class="-screenReader">{{ t('context.contexts') }}</span>
			</template>
			<ul class="max-h-[85vh] overflow-y-auto">
				<li v-for="context in otherContexts" :key="context.id">
					<a :href="context.url" class="pkpDropdown__action">
						{{ context.name }}
					</a>
				</li>
			</ul>
		</Dropdown>
		<a class="app__contextTitle" :href="config.baseUrl">
			{{ session.owner.name || t('common.software') }}
		</a>

		<TopNavActions class="ms-auto" />
	</header>
</template>

<script setup>
import {computed} from 'vue';
import Dropdown from '@/components/Dropdown/Dropdown.vue';
import Icon from '@/components/Icon/Icon.vue';
import SkipLink from '@/components/SkipLink/SkipLink.vue';
import TopNavActions from '@/components/TopNavActions/TopNavActions.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useOpenPage} from '@/composables/useOpenPage';
import {getContextPageUrl} from '@/managers/HostedContextManager/contextUrls';
import {useSessionStore} from '@/stores/sessionStore';

/** Names of routes, with those below them */
const PAGES_OF_EVERY_CONTEXT = [
	'dashboard',
	'settings',
	'announcements',
	'institutions',
	'comments',
	'tools',
	'statistics',
	'issues',
];

defineProps({config: {type: Object, required: true}});

const {t} = useLocalize();
const session = useSessionStore();

const openPage = useOpenPage();

/** Administrators stay on their page. Others may have another role in each context, and begin with their work there. */
const page = computed(() => {
	const {name, params, path} = openPage.value;
	const isInEveryContext =
		PAGES_OF_EVERY_CONTEXT.includes(String(name).split('.')[0]) &&
		Object.keys(params).length === 0;

	return session.user.isSiteAdmin && isInEveryContext
		? path.slice(1)
		: 'dashboard';
});

const otherContexts = computed(() =>
	session.contexts
		.filter((context) => context.id !== session.context?.id)
		.map((context) => ({
			...context,
			url: getContextPageUrl(context, page.value),
		})),
);
</script>
