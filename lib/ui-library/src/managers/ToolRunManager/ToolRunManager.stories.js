import {within, userEvent} from 'storybook/test';
import {getOfficeHandlers, officeMock} from '@/mockFactories/officeMock';
import ToolRunManager from './ToolRunManager.vue';

export default {
	title: 'Managers/ToolRunManager',
	component: ToolRunManager,
	args: {tool: officeMock.tool},
	parameters: {msw: {handlers: getOfficeHandlers('toolRuns', 'toolRun')}},
};

export const Default = {};

export const ViewRun = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const [, , , done] = await canvas.findAllByRole('button', {
			name: 'More Actions',
		});
		await userEvent.click(done);
		await userEvent.click(await canvas.findByRole('menuitem', {name: 'View'}));
	},
};
