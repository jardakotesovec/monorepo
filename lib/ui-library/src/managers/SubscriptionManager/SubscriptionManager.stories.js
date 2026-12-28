import {within, userEvent} from 'storybook/test';
import {getOfficeHandlers} from '@/mockFactories/officeMock';
import SubscriptionManager from './SubscriptionManager.vue';

export default {
	title: 'Managers/SubscriptionManager',
	component: SubscriptionManager,
	parameters: {
		msw: {handlers: getOfficeHandlers('subscriptions', 'subscriptionTypes')},
	},
};

export const Individual = {args: {institutional: false}};

export const Institutional = {args: {institutional: true}};

export const AddSubscription = {
	args: {institutional: false},
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Create New Subscription'));
	},
};
