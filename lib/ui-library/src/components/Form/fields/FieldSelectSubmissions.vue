<template>
	<FieldApiAutosuggest :to-item="toItem" />
</template>

<script setup>
import FieldApiAutosuggest from './FieldApiAutosuggest.vue';
import {useLocalize} from '@/composables/useLocalize';

const {localize} = useLocalize();

/** The `apiUrl` is a list of submissions. */
const toItem = ({id, title}) => ({value: id, label: localize(title)});
</script>
