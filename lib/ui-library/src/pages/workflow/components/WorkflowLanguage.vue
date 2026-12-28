<template>
	<div>
		<span class="text-lg-normal">
			{{ t('submission.list.changeSubmissionLanguage.currentLanguage') }}
		</span>
		{{ ' ' }}
		<span class="text-lg-bold text-heading">{{ submission.languageName }}</span>
		<PkpButton
			v-if="canChange"
			is-link
			:is-disabled="!store.hasAction('languageChange')"
			@click="store.runAction('languageChange')"
		>
			{{ t('submission.list.changeSubmissionLanguage.buttonLabel') }}
		</PkpButton>
	</div>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useWorkflowStore} from '../workflowStore';

defineProps({
	submission: {type: Object, required: true},
	canChange: {type: Boolean, default: false},
});

const {t} = useLocalize();
const store = useWorkflowStore();
</script>
