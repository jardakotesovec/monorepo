<template>
	<div class="flex flex-col gap-8">
		<IssueForm
			v-if="issue.requirements.publisherId"
			id="issueIdentifiers"
			:issue="issue"
			:build="buildPublisherIdForm"
			@changed="emit('changed')"
		/>
		<ItemIdentifiers :id="issue.id" kind="issue" @changed="emit('changed')" />
	</div>
</template>

<script setup>
import {useUrl} from '@/composables/useUrl';
import ItemIdentifiers from '@/managers/IdentifierManager/ItemIdentifiers.vue';
import {t} from '@/utils/i18n';
import IssueForm from './IssueForm.vue';

/** The public identifiers of an issue, except the DOI, which has a page of its own */
defineProps({issue: {type: Object, required: true}});
const emit = defineEmits(['changed']);

function buildPublisherIdForm(form, issue) {
	form.initEmptyForm('issueIdentifiers', {
		action: useUrl(`issues/${issue.id}`).apiUrl.value,
		method: 'PATCH',
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldText('publisherId', {
		label: t('submission.publisherId'),
		description: t('submission.publisherId.description'),
		value: issue.publisherId ?? '',
	});
}
</script>
