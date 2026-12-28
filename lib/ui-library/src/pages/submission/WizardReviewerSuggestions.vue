<template>
	<ItemTable
		:label="t('submission.reviewerSuggestions')"
		:items="items"
		:columns="columns"
		:get-item-title="({name}) => name"
		:get-item-actions="getItemActions"
		:is-loading="isLoading"
		:empty-text="t('submission.wizard.noReviewerSuggestions')"
		@action="(name, suggestion) => actions[name](suggestion)"
	>
		<template #top-controls>
			<PkpButton @click="edit()">
				{{ t('grid.action.addReviewerSuggestion') }}
			</PkpButton>
		</template>
	</ItemTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmissionParts} from '@/composables/useSubmissionParts';
import {buildReviewerSuggestionForm} from './reviewerSuggestionForm.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t, localize} = useLocalize();
const path = `submissions/${props.submission.id}/reviewerSuggestions`;
const {items, isLoading, openPartForm, confirmDeletePart} =
	useSubmissionParts(path);

const columns = [
	{header: t('common.name'), props: {getText: ({name}) => name}},
	{
		header: t('user.affiliation'),
		props: {getText: ({affiliation}) => localize(affiliation)},
	},
	{header: t('user.email'), props: {getText: ({email}) => email}},
];

function getItemActions({can}) {
	return [
		can.update && {label: t('common.edit'), name: 'edit', icon: 'Edit'},
		can.delete && {
			label: t('common.delete'),
			name: 'remove',
			icon: 'Cancel',
			isWarnable: true,
		},
	].filter(Boolean);
}

function edit(suggestion) {
	openPartForm({
		id: 'reviewerSuggestion',
		title: suggestion
			? t('common.editItem', {name: suggestion.name})
			: t('grid.action.addReviewerSuggestion'),
		build: (form) =>
			buildReviewerSuggestionForm(form, path, {
				suggestion,
				publication: props.publication,
			}),
	});
}

function remove(suggestion) {
	confirmDeletePart(suggestion, {
		title: t('grid.action.deleteReviewerSuggestion'),
		message: t('grid.action.deleteReviewerSuggestion.confirmationMessage'),
		confirmLabel: t('grid.action.deleteReviewerSuggestion'),
	});
}

const actions = {edit, remove};
</script>
