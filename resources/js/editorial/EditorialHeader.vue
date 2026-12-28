<template>
	<header class="app__header">
		<SkipLink />
		<Dropdown v-if="otherJournals.length" class="app__headerAction">
			<template #button>
				<Icon icon="Sitemap" class="h-7 w-7" />
				<span class="-screenReader">{{ t('context.contexts') }}</span>
			</template>
			<ul class="max-h-[85vh] overflow-y-auto">
				<li v-for="journal in otherJournals" :key="journal.id">
					<a :href="journal.url" class="pkpDropdown__action">
						{{ journal.name }}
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
import {getJournalPageUrl} from '@/managers/HostedJournalManager/journalUrls';
import {useSessionStore} from '@/stores/sessionStore';

/** Names of routes, with those below them */
const PAGES_OF_EVERY_JOURNAL = [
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

/** Administrators stay on their page. Others may have another role in each journal, and begin with their work there. */
const page = computed(() => {
	const {name, params, path} = openPage.value;
	const isInEveryJournal =
		PAGES_OF_EVERY_JOURNAL.includes(String(name).split('.')[0]) &&
		Object.keys(params).length === 0;

	return session.user.isSiteAdmin && isInEveryJournal
		? path.slice(1)
		: 'dashboard';
});

const otherJournals = computed(() =>
	session.journals
		.filter((journal) => journal.id !== session.journal?.id)
		.map((journal) => ({
			...journal,
			url: getJournalPageUrl(journal, page.value),
		})),
);
</script>
