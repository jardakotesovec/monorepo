<template>
	<FieldApiAutosuggest :to-item="toItem" />
</template>

<script setup>
import FieldApiAutosuggest from './FieldApiAutosuggest.vue';

/** The `apiUrl` is a list of issues. */
const toItem = ({id, identification}) => ({value: id, label: identification});
</script>
