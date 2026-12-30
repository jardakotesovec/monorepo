<template>
	<SubmissionOutcome
		:title="t('submission.submit.submissionComplete')"
		:submission-link="submissionLink"
		:has-links="outcome.hasLinks"
	>
		<p v-strip-unsafe-html="outcome.text"></p>
	</SubmissionOutcome>
</template>

<script setup>
import {computed} from 'vue';
import {useRouter} from 'vue-router';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import SubmissionOutcome from './SubmissionOutcome.vue';
import {useSubmissionWizardPageStore} from './submissionWizardPageStore.js';

const {t} = useLocalize();
const router = useRouter();
const session = useSessionStore();
const store = useSubmissionWizardPageStore();

const submissionLink = computed(() => ({
	name:
		store.submission.can.viewWorkflow && session.can('useEditorialTools')
			? 'dashboard.editorial'
			: 'dashboard.mySubmissions',
	query: {workflowSubmissionId: store.submission.id},
}));

const outcome = computed(() =>
	store.getOutcome({
		// Whether whoever reads this got one
		isConfirmed: !!store.wizard?.confirmationTo.includes(session.user.email),
		submissionUrl: router.resolve(submissionLink.value).href,
	}),
);
</script>
