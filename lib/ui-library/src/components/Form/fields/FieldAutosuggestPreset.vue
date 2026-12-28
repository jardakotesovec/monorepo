<template>
	<FieldBaseAutosuggest
		:suggestions="suggestions"
		:find-item="(value) => options.find((option) => option.value === value)"
		@search="(text) => (search = text)"
	>
		<template v-for="(_, name) in $slots" #[name]="slotProps">
			<slot :name="name" v-bind="slotProps ?? {}" />
		</template>
	</FieldBaseAutosuggest>
</template>

<script setup>
import {computed, ref} from 'vue';
import FieldBaseAutosuggest from './FieldBaseAutosuggest.vue';

/** A choice from options that are all there. Everything else is as in FieldBaseAutosuggest. */
const props = defineProps({
	/** `[{value, label}]` */
	options: {type: Array, required: true},
});

const search = ref('');

const suggestions = computed(() => {
	const text = search.value.toLowerCase();
	return text
		? props.options.filter(({value, label}) =>
				[value, label].some((part) =>
					String(part).toLowerCase().includes(text),
				),
			)
		: [];
});
</script>
