<template>
	<TabbedPage
		name="payments"
		:title="t('common.payments')"
		:get-tabs="getTabs"
	/>
</template>

<script setup>
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useLocalize} from '@/composables/useLocalize';
import PaymentManager from '@/managers/PaymentManager/PaymentManager.vue';

const {t} = useLocalize();

function getTabs() {
	return [
		{
			id: 'openPayments',
			label: t('manager.payment.open'),
			component: PaymentManager,
			props: {isOpen: true},
		},
		{
			id: 'payments',
			label: t('manager.paymentMethod'),
			component: PaymentManager,
			props: {isOpen: false},
		},
	];
}
</script>
