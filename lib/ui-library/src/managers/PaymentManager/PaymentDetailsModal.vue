<template>
	<SideModalBody>
		<template #title>{{ t('manager.payment.details') }}</template>
		<SideModalLayoutBasic>
			<dl class="grid gap-4 text-base-normal sm:grid-cols-[max-content_1fr]">
				<template v-for="{label, text} in details" :key="label">
					<dt class="text-base-bold">{{ label }}</dt>
					<dd>{{ text }}</dd>
				</template>
			</dl>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {getPaymentTypeLabel} from './paymentTypes.js';

/** Everything that is known about a payment that was received */
const props = defineProps({
	/** From the API */
	payment: {type: Object, required: true},
});

const {t} = useLocalize();
const {formatShortDateTime} = useDate();

const details = computed(() => {
	const {id, type, item, user, amount, currency, isWaiver, method, paidAt} =
		props.payment;
	return [
		{label: t('manager.payment.paymentId'), text: id},
		{label: t('manager.payment.timestamp'), text: formatShortDateTime(paidAt)},
		{label: t('common.name'), text: user?.name},
		{label: t('user.username'), text: user?.username},
		{label: t('email.email'), text: user?.email},
		{label: t('manager.payment.paymentType'), text: getPaymentTypeLabel(type)},
		{label: t('manager.payment.item'), text: item.name},
		{
			label: t('manager.payment.amount'),
			text: isWaiver
				? t('payment.waived')
				: [amount, currency].filter(Boolean).join(' '),
		},
		{label: t('manager.payment.paymentMethod'), text: method},
	].filter(({text}) => text);
});
</script>
