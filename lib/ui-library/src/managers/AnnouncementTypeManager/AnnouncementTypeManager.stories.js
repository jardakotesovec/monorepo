import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import AnnouncementTypeManager from './AnnouncementTypeManager.vue';

export default {
	title: 'Managers/AnnouncementTypeManager',
	component: AnnouncementTypeManager,
	parameters: {
		msw: {handlers: getJournalSettingsHandlers('announcementTypes')},
	},
};

export const Default = {};

export const AddType = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Announcement Type'));
	},
};
