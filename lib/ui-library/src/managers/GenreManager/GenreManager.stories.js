import {within, userEvent} from 'storybook/test';
import {getWorkflowSettingsHandlers} from '@/mockFactories/workflowSettingsMock';
import GenreManager from './GenreManager.vue';

export default {
	title: 'Managers/GenreManager',
	component: GenreManager,
	parameters: {msw: {handlers: getWorkflowSettingsHandlers('genres')}},
};

export const Default = {};

export const AddGenre = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByText('Add a Component'),
		);
	},
};
