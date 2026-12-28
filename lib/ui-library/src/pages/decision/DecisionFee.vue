<template>
	<h2 class="text-xl-bold">{{ step.label }}</h2>
	<FieldOptions
		class="mt-4"
		name="requestFee"
		type="radio"
		:label="t('common.payment')"
		:options="options"
		:value="store.input.requestFee"
		:all-errors="store.errors[step.id] ?? {}"
		form-id="decision"
		group-id="fee"
		@change="change"
	/>
</template>

<script setup>
import {computed} from 'vue';
import FieldOptions from '@/components/Form/fields/FieldOptions.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useDecisionPageStore} from './decisionPageStore.js';

const props = defineProps({
	step: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useDecisionPageStore();

const options = computed(() => {
	const {amount, currency} = store.decision.fee;

	return [
		{
			value: true,
			label: t('payment.requestPublicationFee', {
				feeAmount: [amount, currency].filter(Boolean).join(' '),
			}),
		},
		{value: false, label: t('payment.waive')},
	];
});

function change(name, prop, value) {
	if (prop === 'value') {
		store.changeInput(props.step.id, {requestFee: value});
	}
}
</script>
