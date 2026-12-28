<template>
	<div class="border border-light p-4">
		<p class="text-base-normal">{{ text }}</p>
	</div>
</template>

<script setup>
defineProps({text: {type: String, required: true}});
</script>
