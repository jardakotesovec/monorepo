<template>
	<div
		v-for="value in values"
		:key="value.name"
		class="border-b border-light p-4 text-base-normal last:border-b-0"
	>
		<div v-if="value.messages.length" class="mb-2 space-y-2">
			<WizardProblems :messages="value.messages" />
		</div>
		<h4 class="text-base-bold">{{ value.label }}</h4>
		<div
			v-if="value.html"
			v-strip-unsafe-html="value.html"
			dir="auto"
			class="semantic-defaults"
		/>
		<ul v-else-if="value.lines?.length" role="list" class="space-y-2">
			<li v-for="(line, i) in value.lines" :key="i">{{ line }}</li>
		</ul>
		<p v-else>{{ value.emptyText }}</p>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useSubmissionWizardPageStore} from '../submissionWizardPageStore.js';
import WizardProblems from '../WizardProblems.vue';
import {describeValue} from './reviewValues.js';
import {useWizardReviewStore} from './wizardReviewStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
	/** Of the values, see reviewValues.js */
	names: {type: Array, required: true},
	language: {type: String, required: true},
});

const pageStore = useSubmissionWizardPageStore();
const store = useWizardReviewStore(props);

const values = computed(() =>
	props.names
		.map((name) =>
			describeValue(name, props.language, {
				submission: props.submission,
				publication: props.publication,
				categories: pageStore.wizard.categories ?? [],
				citationsText: pageStore.citationsText,
				dataCitations: store.dataCitations ?? [],
				funders: store.funders ?? [],
			}),
		)
		.map((value) => ({
			...value,
			messages: [
				...pageStore.getProblems(value.name, props.language),
				...(props.language === props.publication.locale
					? pageStore.getProblems(value.name)
					: []),
			],
		})),
);
</script>
