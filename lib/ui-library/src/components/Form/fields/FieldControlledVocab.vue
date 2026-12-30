<template>
	<FieldBaseAutosuggest
		:is-multilingual="isMultilingual"
		:locale-key="localeKey"
		:suggestions="suggestions"
		:make-item="allowCustom ? (name) => toItem({name}) : undefined"
		:find-item="toItem"
		@search="(text) => (search = text)"
	/>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import FieldBaseAutosuggest from './FieldBaseAutosuggest.vue';
import {useFetch} from '@/composables/useFetch';
import {findTerms, toItem} from './vocabularyTerms.js';

/**
 * Terms such as keywords, `{name, identifier, …}`: from a vocabulary of the API, or
 * new ones. Everything else is as in FieldBaseAutosuggest.
 */
const props = defineProps({
	/** A list of terms with the parameters `search` and `locale` */
	apiUrl: {type: String, required: true},
	allowCustom: {type: Boolean, default: true},
	isMultilingual: Boolean,
	localeKey: {type: String, default: undefined},
});

const search = ref('');
const {data, fetch} = useFetch(() => props.apiUrl, {
	query: computed(() => ({
		search: search.value,
		...(props.isMultilingual && {locale: props.localeKey}),
	})),
	debouncedMs: 250,
});
watch(search, (text) => text && fetch());

/** The first one is chosen when the field is left, so there are none without a text. */
const suggestions = computed(() =>
	search.value ? findTerms(data.value?.data ?? [], search.value) : [],
);
</script>
