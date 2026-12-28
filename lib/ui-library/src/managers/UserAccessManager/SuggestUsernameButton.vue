<template>
	<div class="pkpFormField">
		<PkpButton @click="onSuggest">{{ label }}</PkpButton>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';

defineProps({
	label: {type: String, required: true},
	onSuggest: {type: Function, required: true},
});
</script>
