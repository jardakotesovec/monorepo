<template>
	<FieldOptions
		v-bind="props"
		class="pkpFormField--showEnsuringLink"
		@click="openGuidelines"
		@change="(...args) => $emit('change', ...args)"
		@set-errors="(...args) => $emit('set-errors', ...args)"
	/>
</template>

<script setup>
import FieldOptions from './FieldOptions.vue';
import {fieldEmits, fieldProps} from '@/components/Form/useField';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';

/** An option with a button in its label, which comes from the translations */
const props = defineProps({
	...fieldProps,
	options: {type: Array, required: true},
});
defineEmits(fieldEmits);

const {t} = useLocalize();
const {openDialog} = useModal();

function openGuidelines(event) {
	if (!event.target.closest('.pkpFormField--options__option button')) {
		return;
	}
	event.preventDefault();
	openDialog({
		title: t('review.anonymousPeerReview.title'),
		message: t('review.anonymousPeerReview'),
		actions: [
			{
				label: t('common.close'),
				isPrimary: true,
				callback: (close) => close(),
			},
		],
		modalStyle: 'primary',
	});
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--showEnsuringLink .pkpFormField--options__option button {
	display: inline;
	padding: 0;
	border: none;
	background: transparent;
	color: @primary;
	text-decoration: underline;
	cursor: pointer;

	&:hover,
	&:focus {
		color: @primary-lift;
	}
}
</style>
