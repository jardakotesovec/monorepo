<template>
	<div class="filterSearch">
		<FieldAutosuggestPreset
			form-id="filter"
			:name="name"
			:label="label"
			:options="options"
			:value="value"
			:selected="selected"
			is-label-inline
			:selected-label="t('common.selectedPrefix')"
			:all-errors="{}"
			@change="change"
		/>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import FieldAutosuggestPreset from '@/components/Form/fields/FieldAutosuggestPreset.vue';
import {useLocalize} from '@/composables/useLocalize';

/** A filter to search in a longer list of options, for the column of filters beside Filter */
const props = defineProps({
	name: {type: String, required: true},
	label: {type: String, required: true},
	/** `[{value, label}]` */
	options: {type: Array, required: true},
	/** The values of the chosen options */
	value: {type: Array, required: true},
});
const emit = defineEmits([
	/** With the values of all options that are chosen now */
	'change',
]);

const {t} = useLocalize();
const selected = computed(() =>
	props.options.filter(({value}) => props.value.includes(value)),
);

/** The field tells the chosen options and their values one after the other. */
function change(name, prop, value) {
	if (prop === 'value') {
		emit('change', value);
	}
}
</script>

<style lang="less">
.filterSearch {
	padding-block: 0.5rem;

	// As small as the other filters
	.pkpAutosuggest__autosuggester {
		line-height: 1.25rem;
	}
}
</style>
