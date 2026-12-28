<template>
	<SubmissionOutcome :title="t('submission.wizard.submissionCancelled')">
		<p>{{ t('submission.wizard.submissionCancelled.description') }}</p>
	</SubmissionOutcome>
</template>

<script setup>
import {useLocalize} from '@/composables/useLocalize';
import SubmissionOutcome from './SubmissionOutcome.vue';

const {t} = useLocalize();
</script>
