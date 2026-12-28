<template>
	<TabbedPage
		name="payments"
		:title="t('manager.subscriptions')"
		:get-tabs="getTabs"
	/>
</template>

<script setup>
import TabbedPage from '@/components/TabbedPage/TabbedPage.vue';
import {useLocalize} from '@/composables/useLocalize';
import PaymentManager from '@/managers/PaymentManager/PaymentManager.vue';
import SubscriptionManager from '@/managers/SubscriptionManager/SubscriptionManager.vue';
import SubscriptionTypeManager from '@/managers/SubscriptionTypeManager/SubscriptionTypeManager.vue';
import {formTab} from '@/pages/settings/settingsFormTab.js';
import {addFeeFields, toFees, toFeeValues} from './feesForm.js';
import {
	addSubscriptionPolicyFields,
	toPolicies,
	toPolicyValues,
} from './subscriptionPoliciesForm.js';

const {t} = useLocalize();

/** Emails have links to `#individual` and `#institutional`. */
function getTabs() {
	return [
		{
			id: 'individual',
			label: t('subscriptionManager.individualSubscriptions'),
			component: SubscriptionManager,
			props: {institutional: false},
		},
		{
			id: 'institutional',
			label: t('subscriptionManager.institutionalSubscriptions'),
			component: SubscriptionManager,
			props: {institutional: true},
		},
		{
			id: 'types',
			label: t('subscriptionManager.subscriptionTypes'),
			component: SubscriptionTypeManager,
		},
		{
			...formTab('subscriptionPolicies', t('manager.subscriptionPolicies'), {
				path: 'subscriptionPolicies',
				addFields: (form, policies) => {
					addSubscriptionPolicyFields(form, policies);
					return toPolicyValues(policies);
				},
				toRequest: toPolicies,
				asksBeforeLeaving: true,
			}),
			isKept: true,
		},
		{
			...formTab('fees', t('manager.paymentTypes'), {
				path: 'fees',
				addFields: (form, fees) => {
					addFeeFields(form, fees);
					return toFeeValues(fees);
				},
				toRequest: toFees,
				asksBeforeLeaving: true,
			}),
			isKept: true,
		},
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
