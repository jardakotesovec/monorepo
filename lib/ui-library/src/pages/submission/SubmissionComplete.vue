<template>
	<SubmissionOutcome
		:title="t('submission.submit.submissionComplete')"
		:submission-link="submissionLink"
	>
		<p>
			{{
				isConfirmed
					? t('submission.submit.whatNext.description')
					: t('submission.submit.whatNext.descriptionWithoutEmail')
			}}
		</p>
	</SubmissionOutcome>
</template>

<script setup>
import {computed} from 'vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import SubmissionOutcome from './SubmissionOutcome.vue';

const props = defineProps({
	submission: {type: Object, required: true},
	/** Whether the journal has sent a confirmation to whoever reads this */
	isConfirmed: {type: Boolean, default: false},
});

const {t} = useLocalize();
const session = useSessionStore();

const submissionLink = computed(() => ({
	name:
		props.submission.can.viewWorkflow && session.can('useEditorialTools')
			? 'dashboard.editorial'
			: 'dashboard.mySubmissions',
	query: {workflowSubmissionId: props.submission.id},
}));
</script>
