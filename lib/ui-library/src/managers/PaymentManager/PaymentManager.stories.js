import {defineApp} from '@/app/app.js';
import {getOfficeHandlers} from '@/mockFactories/officeMock';
import PaymentManager from './PaymentManager.vue';

// Of a journal
defineApp({
	paymentTypes: [
		{type: 'publication', labelKey: 'payment.type.publication'},
		{type: 'purchaseArticle', labelKey: 'payment.type.purchaseArticle'},
		{type: 'purchaseSubscription', labelKey: 'payment.type.subscription'},
	],
});

export default {
	title: 'Managers/PaymentManager',
	component: PaymentManager,
	parameters: {
		msw: {handlers: getOfficeHandlers('payments', 'openPayments')},
	},
};

export const Received = {args: {isOpen: false}};

export const Open = {args: {isOpen: true}};
