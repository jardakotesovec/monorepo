<template>
	<h1 class="text-default">Example page</h1>
	<ExampleCounter />
	<ExampleSubmissions />
</template>

<script setup>
/** Just by importing component, they become available in the template */
import ExampleCounter from './ExampleCounter.vue';
import ExampleSubmissions from './ExampleSubmissions.vue';

import {useExamplePageStore} from './examplePageStore';

// Define Page Props
const props = defineProps({
	/** Which submissions, one of the views of the dashboard */
	view: {type: String, default: 'active'},
});

// Initialise store
useExamplePageStore(props);
</script>
