import {userEvent, within} from 'storybook/test';
import {getSiteHandlers} from '@/mockFactories/siteMock';
import HostedContextManager from './HostedContextManager.vue';

export default {
	title: 'Managers/HostedContextManager',
	component: HostedContextManager,
	parameters: {msw: {handlers: getSiteHandlers('contexts', 'countries')}},
};

export const Default = {};

export const CreateContext = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Create Context'));
	},
};
