<template>
	<template v-if="store.isSkipped(step.id)">
		<h2 class="text-xl-bold">{{ step.label }}</h2>
		<p class="mt-2 text-base-normal">
			{{ t('editor.decision.emailSkipped') }}
		</p>
	</template>
	<Composer
		v-else
		:id="`letter-${step.id}`"
		:message="store.input.messages[step.id]"
		:letter="letter"
		:recipients="letter.recipients"
		:can-change-recipients="step.id === 'reviewers'"
		:can-search-templates="true"
		:attachment-sources="sources"
		:errors="store.errors[step.id] ?? {}"
		@update:message="(message) => store.changeMessage(step.id, message)"
	>
		<template #description>
			<h2 class="text-xl-bold">{{ step.label }}</h2>
			<p class="mb-4 mt-2 text-base-normal">{{ letter.hint }}</p>
		</template>
	</Composer>
</template>

<script setup>
import Composer from '@/components/Composer/Composer.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDecisionPageStore} from './decisionPageStore.js';

const props = defineProps({
	step: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useDecisionPageStore();

const letter = store.decision.letters[props.step.id];
const submissionId = store.submission.id;
const sources = [
	{type: 'upload'},
	{
		type: 'submissionFile',
		props: {submissionId, fileStages: letter.attachableFileStages},
	},
	{type: 'libraryFile', props: {submissionId}},
];
</script>
