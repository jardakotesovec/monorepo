<template>
	<p v-if="emptyText" class="p-4 text-lg-normal">{{ emptyText }}</p>
	<BuiltForm
		v-else
		:id="id"
		:key="version"
		class="-mx-5 first:-mt-5 last:-mb-5"
		:build="build"
		:context="{submission, publication}"
		@changed="(isChanged) => (hasChanges = isChanged)"
		@success="onSaved"
	/>
</template>

<script setup>
import {ref, watch} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useDataChanged} from '@/composables/useDataChanged';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
	/** See BuiltForm */
	id: {type: String, required: true},
	/** `(form, {submission, publication}) => {}`, one of publicationForms.js */
	build: {type: Function, required: true},
	/** Instead of a form without fields */
	emptyText: {type: String, default: ''},
});

const {triggerDataChange} = useDataChanged();
const hasChanges = ref(false);

/**
 * After a change elsewhere, e.g. of the issue while publishing, the form is
 * made again, but not when something was entered here in the meantime.
 */
const version = ref(0);
let known = props.publication.updatedAt;
watch(
	() => props.publication,
	(publication, before) => {
		const isLocked = publication.can.update !== before.can.update;
		if (isLocked || (publication.updatedAt !== known && !hasChanges.value)) {
			version.value++;
			hasChanges.value = false;
		}
		known = publication.updatedAt;
	},
);

function onSaved({updatedAt}) {
	known = updatedAt;
	triggerDataChange();
}
</script>
