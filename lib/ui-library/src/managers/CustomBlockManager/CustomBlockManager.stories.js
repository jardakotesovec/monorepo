import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import CustomBlockManager from './CustomBlockManager.vue';

export default {
	title: 'Managers/CustomBlockManager',
	component: CustomBlockManager,
	parameters: {msw: {handlers: getJournalSettingsHandlers('customBlocks')}},
};

export const Default = {};

export const AddBlock = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Block'));
	},
};
