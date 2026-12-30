import {within, userEvent} from 'storybook/test';
import {getOfficeHandlers, officeMock} from '@/mockFactories/officeMock';
import DoiManager from './DoiManager.vue';

export default {
	title: 'Managers/DoiManager',
	component: DoiManager,
	args: {
		of: 'submissions',
		title: 'Article DOIs',
		settings: officeMock.dois,
	},
	parameters: {msw: {handlers: getOfficeHandlers('doiSubmissions')}},
};

export const Default = {};

export const Expanded = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Bulk Actions'));
		await userEvent.click(await canvas.findByText('Expand all'));
	},
};
