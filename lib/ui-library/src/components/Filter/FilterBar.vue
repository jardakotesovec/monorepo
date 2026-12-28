<template>
	<div class="mb-4 flex flex-wrap gap-4 bg-secondary p-4">
		<FieldSelect
			v-for="filter in filters"
			:key="filter.name"
			:name="filter.name"
			form-id="filter"
			:label="filter.label"
			:options="[{value: '', label: filter.allLabel}, ...filter.options]"
			:value="filter.value ?? ''"
			@change="(name, prop, value) => emit('change', name, value)"
		/>
	</div>
</template>

<script setup>
import FieldSelect from '@/components/Form/fields/FieldSelect.vue';

/** Selects above a table that limit what is in it */
defineProps({
	/** `[{name, label, allLabel, options: [{value, label}], value}]`. `allLabel` is the choice of everything. */
	filters: {type: Array, required: true},
});

const emit = defineEmits([
	/** `(name, value)`; the value is an empty text for everything */
	'change',
]);
</script>
