<template>
	<div class="flex flex-col gap-4">
		<ItemIdentifiers
			v-for="{kind, id, label} in items"
			:id="id"
			:key="`${kind}-${id}`"
			:kind="kind"
			:label="label"
			@changed="triggerDataChange"
		/>
	</div>
</template>

<script setup>
import {ref} from 'vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useLocalize} from '@/composables/useLocalize';
import ItemIdentifiers from '@/managers/IdentifierManager/ItemIdentifiers.vue';
import {loadData} from '@/utils/loadData.js';
import {listItems} from './listItems.js';

/** The public identifiers that plugins add to a version of a book, its chapters, its formats and their files */
const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const {triggerDataChange} = useDataChanged();

const items = ref([]);
load();

async function load() {
	const version = `submissions/${props.submission.id}/publications/${props.publication.id}`;
	const [identifiers, chapters, formats] = await Promise.all(
		['identifiers', `${version}/chapters`, `${version}/publicationFormats`].map(
			(path) => loadData(path),
		),
	);
	items.value = listItems({
		book: {...props.publication, label: t('common.publication')},
		chapters: chapters ?? [],
		formats: formats ?? [],
		// Each identifier says itself what can have one.
		kinds: (identifiers ?? []).flatMap(({kinds}) => kinds),
	});
}
</script>
