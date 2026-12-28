import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import HighlightManager from './HighlightManager.vue';

export default {
	title: 'Managers/HighlightManager',
	component: HighlightManager,
	parameters: {msw: {handlers: getJournalSettingsHandlers('highlights')}},
};

export const Default = {};

export const AddHighlight = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Highlight'));
	},
};

export const Order = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Order'));
	},
};
