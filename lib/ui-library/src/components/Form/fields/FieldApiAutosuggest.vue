<template>
	<FieldBaseAutosuggest
		:suggestions="search ? (data?.data ?? []).map(toItem) : []"
		@search="(text) => (search = text)"
	/>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import FieldBaseAutosuggest from './FieldBaseAutosuggest.vue';
import {useFetch} from '@/composables/useFetch';

/** A choice from a list of the API. Everything else is as in FieldBaseAutosuggest. */
const props = defineProps({
	/** A list of the API with the parameter `search` */
	apiUrl: {type: String, required: true},
	/** More parameters of the list */
	getParams: {type: Object, default: () => ({})},
	/** Makes `{value, label}` of an entry of the list */
	toItem: {type: Function, required: true},
});

const search = ref('');
const {data, fetch} = useFetch(() => props.apiUrl, {
	query: computed(() => ({...props.getParams, search: search.value})),
	debouncedMs: 250,
});

watch(search, (text) => text && fetch());
</script>
