import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import LanguageManager from './LanguageManager.vue';

export default {
	title: 'Managers/LanguageManager',
	component: LanguageManager,
	parameters: {
		msw: {
			handlers: getJournalSettingsHandlers('languages/available', 'languages'),
		},
	},
};

export const Default = {};

export const AddLanguages = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Languages'));
	},
};
