<template>
	<PkpTableCell>
		<div v-for="{id, funder} in rows" :key="id">{{ funder }}</div>
	</PkpTableCell>
</template>

<script setup>
defineProps({rows: {type: Array, required: true}});
</script>
