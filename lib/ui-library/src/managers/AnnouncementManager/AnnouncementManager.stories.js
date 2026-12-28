import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import AnnouncementManager from './AnnouncementManager.vue';

export default {
	title: 'Managers/AnnouncementManager',
	component: AnnouncementManager,
	parameters: {
		msw: {
			handlers: getJournalSettingsHandlers(
				'announcements',
				'announcementTypes',
			),
		},
	},
};

export const Default = {};

export const EditAnnouncement = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const menus = await canvas.findAllByLabelText('More Actions');
		await userEvent.click(menus[0]);
		await userEvent.click(await within(document.body).findByText('Edit'));
	},
};
