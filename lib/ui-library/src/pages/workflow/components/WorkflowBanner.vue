<template>
	<div
		class="-mx-5 -mt-5 bg-attention p-5 text-center text-base-normal text-on-dark"
	>
		{{ text }}
	</div>
</template>

<script setup>
defineProps({text: {type: String, required: true}});
</script>
