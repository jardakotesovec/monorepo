import {getOfficeHandlers} from '@/mockFactories/officeMock';
import PaymentManager from './PaymentManager.vue';

export default {
	title: 'Managers/PaymentManager',
	component: PaymentManager,
	parameters: {
		msw: {handlers: getOfficeHandlers('payments', 'openPayments')},
	},
};

export const Received = {args: {isOpen: false}};

export const Open = {args: {isOpen: true}};
