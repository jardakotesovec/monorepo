<template>
	<div v-if="letter.templates.length || canSearch" class="composer__templates">
		<h3 class="composer__templates__heading">
			{{ t('common.emailTemplates') }}
		</h3>
		<Search
			v-if="canSearch"
			class="composer__templates__search"
			:search-label="t('common.findTemplate')"
			:search-phrase="searchPhrase"
			@search-phrase-changed="search"
		/>
		<div v-if="isLoading" class="composer__templates__searching" role="status">
			<Spinner />
			{{ t('common.searching') }}
		</div>
		<ul
			class="composer__templates__list"
			aria-live="polite"
			:aria-label="searchPhrase ? t('search.searchResults') : undefined"
		>
			<li v-if="searchPhrase && !isLoading && !templates.length">
				{{ t('common.noItemsFound') }}
			</li>
			<li v-for="template in templates" :key="template.key">
				<button
					type="button"
					class="composer__template"
					@click="emit('choose', template)"
				>
					<span class="composer__template__name -linkButton block">
						{{ template.name?.[locale] || localize(template.name) }}
					</span>
					<span dir="auto" class="composer__template__body block">
						{{ getSnippet(template.body?.[locale] || localize(template.body)) }}
					</span>
				</button>
			</li>
			<li v-if="hiddenCount">
				<PkpButton is-link class="mt-2" @click="showAll">
					<Icon icon="Add" class="h-3 w-3" :inline="true" />
					{{ t('common.numberedMore', {number: hiddenCount}) }}
				</PkpButton>
			</li>
		</ul>
	</div>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Icon from '@/components/Icon/Icon.vue';
import Search from '@/components/Search/Search.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import {getSnippet} from './message.js';

/** The texts an email can begin with: those for this email, or any that is found. */
const props = defineProps({
	letter: {type: Object, required: true},
	locale: {type: String, required: true},
	/** Offer all templates of the journal */
	canSearch: {type: Boolean, default: false},
});

const emit = defineEmits(['choose']);

const {t, localize} = useLocalize();

const searchPhrase = ref('');
const perPage = ref(10);
const {data, isLoading, fetch} = useFetch(useUrl('emailTemplates').apiUrl, {
	query: computed(() => ({
		search: searchPhrase.value,
		perPage: perPage.value,
	})),
});

const templates = computed(() =>
	searchPhrase.value ? (data.value?.data ?? []) : props.letter.templates,
);
const hiddenCount = computed(() =>
	searchPhrase.value && data.value
		? Math.max(0, data.value.meta.total - data.value.data.length)
		: 0,
);

function search(phrase) {
	searchPhrase.value = phrase.trim();
	perPage.value = 10;
	data.value = null;
	if (searchPhrase.value) {
		fetch();
	}
}

function showAll() {
	perPage.value = 100;
	fetch();
}
</script>
