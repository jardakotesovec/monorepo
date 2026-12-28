<template>
	<div v-if="store.isLoading">
		<Spinner />
		<span class="-screenReader">{{ t('common.loading') }}</span>
	</div>
	<template v-else-if="store.decision && store.submission">
		<nav :aria-label="t('navigation.breadcrumbLabel')" class="text-base-normal">
			<router-link
				class="text-primary hover:underline"
				:to="{name: 'dashboard.editorial'}"
			>
				{{ t('navigation.dashboard') }}
			</router-link>
			<span class="px-1" aria-hidden="true">/</span>
			<router-link class="text-primary hover:underline" :to="store.returnTo">
				{{ store.submission.id }}
				<template v-if="store.submission.authorsShort">
					{{ store.submission.authorsShort }},
				</template>
				<span v-strip-unsafe-html="store.submission.title" dir="auto" />
			</router-link>
		</nav>
		<h1 ref="headingElement" class="mt-4 text-3xl-bold" tabindex="-1">
			{{ heading }}
		</h1>
		<p class="text-base-normal">{{ store.decision.description }}</p>

		<div class="mt-8 space-y-2" role="alert">
			<Notification
				v-for="step in store.stepsWithErrors"
				:key="step.id"
				type="warning"
			>
				{{ t('editor.decision.stepError', {stepName: step.label}) }}
				<PkpButton is-link @click="store.openStep(step.id)">
					{{ t('common.viewError') }}
				</PkpButton>
			</Notification>
			<Notification
				v-for="message in store.otherErrors"
				:key="message"
				type="warning"
			>
				{{ message }}
			</Notification>
		</div>

		<Steps
			v-if="store.currentStep"
			class="decision mt-4"
			:current="store.currentStep.id"
			:started-steps="store.startedSteps"
			:label="t('editor.decision.completeSteps')"
			:progress-label="t('common.showingSteps')"
			:show-steps-label="t('common.showAllSteps')"
			@step:open="store.openStep"
		>
			<Step
				v-for="step in store.steps"
				:id="step.id"
				:key="step.id"
				:label="step.label"
			>
				<div
					v-if="store.currentStep.id === step.id"
					class="border border-light bg-secondary p-8"
				>
					<component
						:is="Components[step.component] || step.component"
						:key="step.id"
						:step="step"
					/>
				</div>
			</Step>
		</Steps>

		<div
			class="border-light bg-secondary"
			:class="store.currentStep ? 'border border-t-0 p-8' : 'mt-8'"
		>
			<ButtonRow>
				<template #end>
					<PkpButton
						v-if="store.currentStep?.canBeSkipped"
						is-link
						:is-disabled="isBusy"
						@click="store.toggleSkipped(store.currentStep.id)"
					>
						{{
							store.isSkipped(store.currentStep.id)
								? t('editor.decision.dontSkipEmail')
								: t('editor.decision.skipEmail')
						}}
					</PkpButton>
				</template>
				<Spinner v-if="store.isRecording" />
				<PkpButton is-warnable :is-disabled="isBusy" @click="store.cancel">
					{{ t('common.cancel') }}
				</PkpButton>
				<PkpButton
					v-if="store.currentIndex > 0"
					:is-disabled="isBusy"
					@click="store.openPreviousStep"
				>
					{{ t('help.previous') }}
				</PkpButton>
				<PkpButton
					:is-primary="store.isOnLastStep"
					:is-disabled="isBusy"
					@click="store.openNextStep"
				>
					{{
						store.isOnLastStep
							? t('editor.decision.recordDecision')
							: t('common.continue')
					}}
				</PkpButton>
			</ButtonRow>
		</div>
	</template>
	<h1 v-else-if="store.refusal" class="app__pageHeading">
		{{ store.refusal }}
	</h1>
	<template v-else-if="store.obstacle">
		<Notification type="warning">{{ store.obstacle }}</Notification>
		<PkpButton class="mt-4" @click="store.goBack">
			{{ t('submission.list.viewSubmissionSummary') }}
		</PkpButton>
	</template>
	<p v-else>{{ t('api.404.resourceNotFound') }}</p>
</template>

<script setup>
import {computed, nextTick, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import Step from '@/components/Steps/Step.vue';
import Steps from '@/components/Steps/Steps.vue';
import {useLeaveGuard} from '@/composables/useLeaveGuard';
import {useLocalize} from '@/composables/useLocalize';
import DecisionFee from './DecisionFee.vue';
import DecisionFiles from './DecisionFiles.vue';
import DecisionLetter from './DecisionLetter.vue';
import {useDecisionPageStore} from './decisionPageStore.js';

const props = defineProps({
	submissionId: {type: Number, required: true},
	/** The word of the API, e.g. `accept` */
	decisionType: {type: String, required: true},
	reviewRoundId: {type: Number, default: null},
	/** The page of this application to go back to */
	ret: {type: String, default: null},
});

/** Plugins register theirs with `pkp.registry.registerComponent()`. */
const Components = {DecisionFee, DecisionFiles, DecisionLetter};

const {t} = useLocalize();
const store = useDecisionPageStore(props);

const isBusy = computed(() => store.isRecording || store.isRecorded);
/** With the name of the step only if there are several. */
const heading = computed(() =>
	store.steps.length > 1 && store.currentStep
		? `${t('semicolon', {label: store.decision.label})} ${store.currentStep.label}`
		: store.decision.label,
);

// A step begins at its top, also for screen readers.
const headingElement = ref(null);
watch(
	() => store.currentStep?.id,
	async (id, previousId) => {
		if (previousId) {
			await nextTick();
			window.scrollTo({top: 0});
			headingElement.value?.focus({preventScroll: true});
		}
	},
);

useLeaveGuard(store.needsQuestion, {
	title: t('editor.decision.cancelDecision'),
	message: t('editor.decision.cancelDecision.confirmation'),
	leaveLabel: t('editor.decision.cancelDecision'),
	stayLabel: t('common.keepWorking'),
});
</script>

<style lang="less">
// The step already has a border around it.
.decision .composer {
	border: none;

	.panelSection {
		padding: 0;
	}
}
</style>
