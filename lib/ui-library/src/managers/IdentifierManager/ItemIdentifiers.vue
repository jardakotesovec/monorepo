<template>
	<IdentifierEditor
		v-for="identifier in identifiers"
		:key="identifier.name"
		:identifier="identifier"
		:item-path="path"
		:heading="label ? `${identifier.title}: ${label}` : identifier.title"
		@changed="changed"
	/>
</template>

<script setup>
import {computed} from 'vue';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import IdentifierEditor from './IdentifierEditor.vue';

/** The public identifiers of one item, except the DOI, which has a page of its own */
const props = defineProps({
	/** As the API calls it in the address: "publication", or what the application has beside it */
	kind: {type: String, required: true},
	id: {type: Number, required: true},
	/** What the item is called, where there are several */
	label: {type: String, default: ''},
});
const emit = defineEmits(['changed']);

const path = `identifiers/${props.kind}/${props.id}`;
const {data, fetch} = useFetch(useUrl(path).apiUrl);
const identifiers = computed(() => data.value?.data ?? []);
fetch();

async function changed() {
	await fetch();
	emit('changed');
}
</script>
