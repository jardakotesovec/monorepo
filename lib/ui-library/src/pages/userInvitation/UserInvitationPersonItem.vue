<template>
	<div>
		<dt class="text-base-normal text-secondary">{{ label }}</dt>
		<dd class="flex items-center pt-1 text-lg-normal">
			<div v-if="html" v-strip-unsafe-html="html" dir="auto"></div>
			<span v-else class="whitespace-pre-line">{{ value || '—' }}</span>
			<slot />
		</dd>
	</div>
</template>

<script setup>
defineProps({
	label: {type: String, required: true},
	value: {type: String, default: null},
	/** Instead of the value */
	html: {type: String, default: null},
});
</script>
