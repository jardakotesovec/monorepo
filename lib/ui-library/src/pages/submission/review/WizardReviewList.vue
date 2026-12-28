<template>
	<div
		v-if="messages.length || (items && !items.length)"
		class="space-y-2 p-4 text-base-normal"
	>
		<WizardProblems :messages="messages" />
		<p v-if="items && !items.length && !messages.length">{{ emptyText }}</p>
	</div>
	<ul v-if="items?.length" role="list">
		<li
			v-for="item in items"
			:key="item.id"
			class="flex items-center justify-between gap-2 px-4 py-2 text-base-normal"
		>
			<slot :item="item" />
		</li>
	</ul>
</template>

<script setup>
import {computed} from 'vue';
import {useSubmissionWizardPageStore} from '../submissionWizardPageStore.js';
import WizardProblems from '../WizardProblems.vue';

const props = defineProps({
	/** Null until they are loaded */
	items: {type: Array, default: null},
	/** What the API calls the list */
	property: {type: String, required: true},
	emptyText: {type: String, required: true},
});

const store = useSubmissionWizardPageStore();
const messages = computed(() => store.getProblems(props.property));
</script>
