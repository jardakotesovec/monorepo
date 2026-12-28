<template>
	<div>
		<div class="composer__text">
			<label :for="inputId">{{ label }}</label>
			<input
				:id="inputId"
				v-model="text"
				type="text"
				:name="name"
				:aria-describedby="errors.length ? errorId : undefined"
				:aria-invalid="!!errors.length"
			/>
		</div>
		<FieldError v-if="errors.length" :id="errorId" :messages="errors" />
	</div>
</template>

<script setup>
import {useId} from 'vue';
import FieldError from '@/components/Form/FieldError.vue';

/** One line at the top of an email */
defineProps({
	name: {type: String, required: true},
	label: {type: String, required: true},
	errors: {type: Array, default: () => []},
});

const text = defineModel({type: String, required: true});

const inputId = useId();
const errorId = useId();
</script>
