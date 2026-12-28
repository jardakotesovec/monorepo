import {within, userEvent} from 'storybook/test';
import {getOfficeHandlers} from '@/mockFactories/officeMock';
import SubscriptionTypeManager from './SubscriptionTypeManager.vue';

export default {
	title: 'Managers/SubscriptionTypeManager',
	component: SubscriptionTypeManager,
	parameters: {
		msw: {handlers: getOfficeHandlers('subscriptionTypes', 'currencies')},
	},
};

export const Default = {};

export const AddType = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(
			await canvas.findByText('Create New Subscription Type'),
		);
	},
};
