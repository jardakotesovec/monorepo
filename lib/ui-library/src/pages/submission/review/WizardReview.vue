<template>
	<div role="status">
		<Notification
			v-if="store.problems.length && !store.isChecking"
			type="warning"
			class="mb-8"
		>
			{{ t('submission.wizard.errors') }}
		</Notification>
	</div>
	<div v-if="otherProblems.length" class="mb-8 space-y-2">
		<WizardProblems :messages="otherProblems" />
	</div>

	<section
		v-for="{step, panel} in panels"
		:key="panel.id"
		class="mb-8 rounded border border-light last:mb-0"
		:aria-labelledby="`review-${panel.id}`"
	>
		<div
			class="flex items-center justify-between gap-2 border-b border-light px-4 py-2"
		>
			<h3 :id="`review-${panel.id}`" class="text-lg-bold">
				{{ panel.title }}
			</h3>
			<PkpButton
				:aria-describedby="`review-${panel.id}`"
				@click="store.openStep(step)"
			>
				{{ t('common.edit') }}
			</PkpButton>
		</div>
		<div
			v-if="panel.property && store.getProblems(panel.property).length"
			class="space-y-2 px-4 pt-4"
		>
			<WizardProblems :messages="store.getProblems(panel.property)" />
		</div>
		<component
			:is="Components[panel.component] || panel.component"
			:submission="submission"
			:publication="publication"
			v-bind="panel.props"
		/>
	</section>

	<section
		v-if="store.wizard.copyrightNotice"
		class="mt-8"
		:aria-labelledby="confirmationId"
	>
		<h3 :id="confirmationId" class="text-lg-bold">
			{{ t('author.submit.confirmation') }}
		</h3>
		<p class="mt-1 text-base-normal">{{ t('submission.wizard.confirm') }}</p>
		<h4 class="mt-4 text-base-bold">{{ t('submission.copyright') }}</h4>
		<p class="mt-1 text-base-normal">
			{{ t('submission.copyright.description') }}
		</p>
		<div
			v-strip-unsafe-html="localize(store.wizard.copyrightNotice)"
			dir="auto"
			class="semantic-defaults mt-4 text-base-normal"
		/>
		<label class="mt-4 flex items-center gap-2 text-base-normal">
			<input v-model="store.isCopyrightAgreed" type="checkbox" />
			{{ t('submission.copyright.agree') }}
		</label>
	</section>

	<div
		v-if="store.isChecking"
		role="alert"
		class="absolute inset-0 z-10 bg-secondary/75 pt-4 text-center text-base-normal"
	>
		<Spinner />
		{{ t('submission.wizard.validating') }}
	</div>
</template>

<script setup>
import {computed, useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Notification from '@/components/Notification/Notification.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionWizardPageStore} from '../submissionWizardPageStore.js';
import WizardProblems from '../WizardProblems.vue';
import WizardReviewContributors from './WizardReviewContributors.vue';
import WizardReviewFiles from './WizardReviewFiles.vue';
import WizardReviewSuggestions from './WizardReviewSuggestions.vue';
import WizardReviewValues from './WizardReviewValues.vue';
import {useWizardReviewStore} from './wizardReviewStore.js';

/** Plugins register theirs with `pkp.registry.registerComponent()`. */
const Components = {
	WizardReviewContributors,
	WizardReviewFiles,
	WizardReviewSuggestions,
	WizardReviewValues,
};

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const store = useSubmissionWizardPageStore();
useWizardReviewStore(props);
const confirmationId = useId();

const panels = computed(() =>
	store.steps.flatMap((step) =>
		store.getReviewPanels(step).map((panel) => ({step: step.step, panel})),
	),
);

/** What none of the panels shows, e.g. that the section was closed */
const otherProblems = computed(() => {
	const shown = panels.value.flatMap(({panel}) => panel.properties ?? []);
	return store.problems
		.filter(({property}) => !shown.includes(property))
		.map(({message}) => message);
});
</script>
