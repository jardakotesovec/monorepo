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
const suggestions = computed(() => {
	const text = search.value.toLowerCase();
	if (!text) {
		return [];
	}
	// What was found before is narrowed down until there is an answer.
	return (data.value?.data ?? [])
		.map(toItem)
		.filter(
			({label, identifier}) =>
				label !== search.value &&
				[label, identifier].some((part) => part?.toLowerCase().includes(text)),
		);
});

/** The API has terms without an identifier as text only. */
function toItem(term) {
	const value = typeof term === 'string' ? {name: term} : term;
	const {name, label, identifier, ...extraItems} = value;

	return {value, label: label ?? name, identifier, extraItems};
}
</script>
