<template>
	<div class="flex flex-col gap-4">
		<ItemIdentifiers
			:id="publication.id"
			kind="publication"
			:label="t('common.publication')"
			@changed="triggerDataChange"
		/>
		<ItemIdentifiers
			v-for="galley in galleys"
			:id="galley.id"
			:key="galley.id"
			kind="galley"
			:label="t('doi.editor.preview.galleys', {galleyLabel: galley.label})"
			@changed="triggerDataChange"
		/>
	</div>
</template>

<script setup>
import {ref} from 'vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useLocalize} from '@/composables/useLocalize';
import ItemIdentifiers from '@/managers/IdentifierManager/ItemIdentifiers.vue';
import {loadData} from '@/utils/loadData';

/** The public identifiers of a version and its galleys that plugins add, e.g. URNs */
const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const {triggerDataChange} = useDataChanged();

const galleys = ref([]);
loadData(
	`submissions/${props.submission.id}/publications/${props.publication.id}/galleys`,
).then((data) => (galleys.value = data ?? []));
</script>
