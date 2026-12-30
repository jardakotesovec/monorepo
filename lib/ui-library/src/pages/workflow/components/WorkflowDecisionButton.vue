<template>
	<div>
		<PkpButton
			:is-primary="PrimaryDecisions.includes(decision.like)"
			:is-warnable="WarnableDecisions.includes(decision.like)"
			:is-disabled="!!obstacle"
			:aria-describedby="obstacle ? obstacleId : undefined"
			@click="store.takeDecision(possible)"
		>
			{{ label }}
		</PkpButton>
		<p v-if="obstacle" :id="obstacleId" class="mt-1 text-sm-normal">
			{{ obstacle.message }}
		</p>
	</div>
</template>

<script setup>
import {computed, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useWorkflowStore} from '../workflowStore';

/** Compared with `like`. The usual way on */
const PrimaryDecisions = ['sendToReview', 'accept', 'sendToProduction'];

/** They end the work or take it back. */
const WarnableDecisions = [
	'initialDecline',
	'decline',
	'cancelReviewRound',
	'backFromCopyediting',
	'backFromProduction',
];

const props = defineProps({
	/** From `possibleDecisions`: one, or the two of which the editor chooses. */
	decisions: {type: Array, required: true},
});

const {t} = useLocalize();
const store = useWorkflowStore();
const obstacleId = useId();
const decision = computed(() => props.decisions[0]);
/** The decision is called "New Review Round", what the button does is to create it. */
const label = computed(() =>
	decision.value.like === 'newReviewRound'
		? t('editor.submission.createNewRound')
		: decision.value.label,
);
const possible = computed(() =>
	props.decisions.filter(({obstacle}) => !obstacle),
);
const obstacle = computed(() =>
	possible.value.length ? null : decision.value.obstacle,
);
</script>
