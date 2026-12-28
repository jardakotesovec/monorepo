<template>
	<FieldApiAutosuggest :to-item="toItem" />
</template>

<script setup>
import FieldApiAutosuggest from './FieldApiAutosuggest.vue';

/** The `apiUrl` is a list of users. */
const toItem = ({id, name}) => ({value: id, label: name});
</script>
