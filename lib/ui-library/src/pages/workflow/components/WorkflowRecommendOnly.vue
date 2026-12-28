<template>
	<div v-if="obstacle || (isLoaded && own)" class="w-full border border-light">
		<h3 class="p-4 uppercase text-heading">
			{{ t('editor.submission.recommendation') }}
		</h3>
		<div class="border-t border-light p-4 text-lg-normal text-default">
			<p v-if="obstacle">{{ obstacle.message }}</p>
			<template v-else>
				<p>{{ own.label }}</p>
				<PkpButton
					v-if="!isChanging"
					class="-ms-3 mt-2"
					is-link
					@click="isChanging = true"
				>
					{{ t('editor.submission.workflowDecision.changeDecision') }}
				</PkpButton>
			</template>
		</div>
	</div>
	<div
		v-if="!obstacle && isLoaded && (!own || isChanging)"
		ref="buttons"
		class="flex flex-col items-start gap-y-2"
	>
		<WorkflowDecisionButton
			v-for="group in groupDecisions(decisions)"
			:key="group[0].type"
			:decisions="group"
		/>
	</div>
</template>

<script setup>
import {computed, nextTick, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {groupDecisions} from '../composables/useWorkflowConfig';
import {useRecommendations} from '../composables/useRecommendations';
import WorkflowDecisionButton from './WorkflowDecisionButton.vue';

/** For editors who do not decide themselves, but recommend it to one who does. */
const props = defineProps({
	submission: {type: Object, required: true},
	reviewRound: {type: Object, required: true},
	/** From `possibleDecisions` */
	decisions: {type: Array, required: true},
});

const {t} = useLocalize();
const {isLoaded, own} = useRecommendations(props);
const isChanging = ref(false);
const buttons = ref(null);

/** The same for all: there is nobody to whom it could be recommended. */
const obstacle = computed(() =>
	props.decisions.every((decision) => decision.obstacle)
		? props.decisions[0].obstacle
		: null,
);

// The button that was pressed is gone.
watch(isChanging, async () => {
	await nextTick();
	buttons.value?.querySelector('button')?.focus();
});
</script>
