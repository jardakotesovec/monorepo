<template>
	<SideModalBody>
		<template #title>{{ decisions[0].label }}</template>
		<SideModalLayoutBasic>
			<PkpForm
				v-bind="form"
				@set="set"
				@success="({decision}) => onChosen(decision)"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import PkpForm from '@/components/Form/Form.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useForm} from '@/composables/useForm';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	/** From `possibleDecisions`: one without and one with another round of reviews. */
	decisions: {type: Array, required: true},
	/** Gets the type of the chosen decision. */
	onChosen: {type: Function, required: true},
});

const {t} = useLocalize();
const {form, set, initEmptyForm, addPage, addGroup, addFieldOptions} =
	useForm();

/** By `like`: a press has a decision of its own for each of its two reviews. */
const labels = {
	requestRevisions: t('editor.review.NotifyAuthorRevisions'),
	requestResubmission: t('editor.review.NotifyAuthorResubmit'),
	recommendRevisions: t('editor.review.NotifyAuthorRevisions.recommendation'),
	recommendResubmission: t('editor.review.NotifyAuthorResubmit.recommendation'),
};

initEmptyForm('workflowRevision');
addPage('default', {submitButton: {label: t('help.next')}});
addGroup('default', {pageId: 'default'});
addFieldOptions('decision', 'radio', {
	groupId: 'default',
	label: t('editor.review.newReviewRound'),
	options: props.decisions.map(({type, like}) => ({
		value: type,
		label: labels[like],
	})),
	value: props.decisions[0].type,
});
</script>
