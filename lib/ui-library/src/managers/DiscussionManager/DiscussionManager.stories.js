import {userEvent, within} from 'storybook/test';
import {getEditingHandlers, submission} from '@/mockFactories/editingMock';
import DiscussionManager from './DiscussionManager.vue';

export default {
	title: 'Managers/DiscussionManager',
	component: DiscussionManager,
	args: {submission, stage: 'copyediting'},
	parameters: {msw: {handlers: getEditingHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getEditingHandlers({tasks: []})}},
};

export const Add = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByRole('button', {name: 'Add'}),
		);
	},
};

export const View = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByRole('button', {
				name: 'Which spelling do we use?',
			}),
		);
	},
};
