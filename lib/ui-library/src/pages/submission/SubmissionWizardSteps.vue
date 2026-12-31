<template>
	<p class="text-base-normal">
		{{ store.submission.id }}
		<template v-if="store.submission.authorsShort">
			<span class="px-1" aria-hidden="true">/</span>
			{{ store.submission.authorsShort }}
		</template>
		<template v-if="submissionTitle">
			<span class="px-1" aria-hidden="true">/</span>
			<span v-strip-unsafe-html="submissionTitle" dir="auto" />
		</template>
	</p>
	<div class="mb-1 mt-4 flex flex-wrap items-center gap-4">
		<h1 class="flex-1 text-3xl-bold">{{ store.title }}</h1>
		<PkpButton :is-disabled="!canLeave" @click="store.saveForLater">
			{{ t('reviewer.submission.saveReviewForLater') }}
		</PkpButton>
	</div>
	<p v-if="store.startText" class="text-base-normal">
		<span :id="startTextId" v-strip-unsafe-html="store.startText" />
		{{ ' ' }}
		<button
			class="-linkButton"
			:aria-describedby="startTextId"
			@click="store.changeStart"
		>
			{{ t('manager.reviewerSearch.change') }}
		</button>
	</p>

	<!-- Other steps are another component: it knows them in the order in which they were added. -->
	<Steps
		:key="store.steps.map(({step}) => step).join()"
		class="submissionWizard mt-8"
		:current="store.currentStep.step"
		:started-steps="store.startedSteps"
		:label="t('submission.wizard.completeSteps')"
		:progress-label="t('common.showingSteps')"
		:show-steps-label="t('common.showAllSteps')"
		@step:open="store.openStep"
	>
		<Step
			v-for="step in store.steps"
			:id="step.step"
			:key="step.step"
			:label="step.label"
		>
			<Panel v-if="store.currentStep.step === step.step">
				<PanelSection
					v-for="(section, index) in store.sections"
					:key="`${section.id}-${store.formsVersion}`"
				>
					<template #header>
						<template v-if="index === 0">
							<h2>
								{{ headings[step.step] ?? step.label }}
							</h2>
							<div
								v-strip-unsafe-html="localize(step.help)"
								dir="auto"
								class="semantic-defaults"
							/>
						</template>
						<template v-else-if="section.title">
							<h2>{{ section.title }}</h2>
							<p v-if="section.description">{{ section.description }}</p>
						</template>
					</template>
					<div
						v-if="
							section.property && store.getProblems(section.property).length
						"
						class="mb-4 space-y-2"
					>
						<WizardProblems :messages="store.getProblems(section.property)" />
					</div>
					<WizardForm
						v-if="section.build"
						:id="section.id"
						:build="section.build"
						:context="{
							submission: store.submission,
							publication: store.publication,
							wizard: store.wizard,
							citationsText: store.citationsText,
						}"
						:problems="store.problems"
						@edited="(changes) => store.save(section.target, changes)"
					/>
					<component
						:is="Components[section.component] || section.component"
						v-else
						:submission="store.submission"
						:publication="store.publication"
						v-bind="section.props"
					/>
				</PanelSection>
			</Panel>
		</Step>
	</Steps>

	<div class="border border-t-0 border-light bg-secondary p-8">
		<ButtonRow>
			<template #end>
				<PkpButton
					v-if="!store.isOnFirstStep"
					:is-warnable="true"
					@click="store.openPreviousStep"
				>
					{{ t('common.back') }}
				</PkpButton>
			</template>
			<span
				role="status"
				class="text-base-normal"
				:class="{'text-negative': store.saveStatus.isDisconnected}"
			>
				<Spinner
					v-if="store.saveStatus.isSaving || store.saveStatus.isDisconnected"
				/>
				{{ store.saveStatus.message }}
			</span>
			<PkpButton
				v-if="store.submission.can.delete"
				:is-warnable="true"
				:is-link="true"
				@click="store.cancelSubmission"
			>
				{{ t('common.cancel') }}
			</PkpButton>
			<PkpButton :is-disabled="!canLeave" @click="store.saveForLater">
				{{ t('reviewer.submission.saveReviewForLater') }}
			</PkpButton>
			<PkpButton
				:is-primary="true"
				:is-disabled="store.isOnLastStep && !store.canSubmit"
				@click="store.openNextStep"
			>
				{{ store.isOnLastStep ? t('form.submit') : t('common.continue') }}
			</PkpButton>
		</ButtonRow>
	</div>
</template>

<script setup>
import {computed, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import Panel from '@/components/Panel/Panel.vue';
import PanelSection from '@/components/Panel/PanelSection.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import Step from '@/components/Steps/Step.vue';
import Steps from '@/components/Steps/Steps.vue';
import {useLocalize} from '@/composables/useLocalize';
import ContributorManager from '@/managers/ContributorManager/ContributorManager.vue';
import DataCitationManager from '@/managers/DataCitationManager/DataCitationManager.vue';
import FunderManager from '@/managers/FunderManager/FunderManager.vue';
import WizardFiles from './files/WizardFiles.vue';
import WizardReview from './review/WizardReview.vue';
import {useSubmissionWizardPageStore} from './submissionWizardPageStore.js';
import WizardForm from './WizardForm.vue';
import WizardProblems from './WizardProblems.vue';
import WizardReviewerSuggestions from './WizardReviewerSuggestions.vue';

/** Plugins register theirs with `pkp.registry.registerComponent()`. */
const Components = {
	ContributorManager,
	DataCitationManager,
	FunderManager,
	WizardFiles,
	WizardReview,
	WizardReviewerSuggestions,
};

const {t, localize} = useLocalize();

/** Of the steps that have a longer heading than their name */
const headings = {
	details: t('submission.details'),
	review: t('submission.reviewAndSubmit'),
};
const store = useSubmissionWizardPageStore();
const startTextId = useId();

const canLeave = computed(
	() => !store.isLeaving && !store.saveStatus.isDisconnected,
);
const submissionTitle = computed(() =>
	localize(store.publication.title, store.publication.locale),
);
</script>

<style lang="less">
@import '../../styles/_import';

.submissionWizard .pkpSteps__buttonWrapper {
	margin-bottom: 2rem;
	border: @bg-border-light;
	border-radius: @radius;
}
</style>
