import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import NavigationMenuManager from './NavigationMenuManager.vue';

export default {
	title: 'Managers/NavigationMenuManager',
	component: NavigationMenuManager,
	parameters: {
		msw: {
			handlers: getJournalSettingsHandlers(
				'navigationMenus',
				'navigationMenuItems/types',
				'navigationMenuItems',
				'settings/contact',
			),
		},
	},
};

export const Default = {};

export const EditMenu = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const menus = await canvas.findAllByLabelText('More Actions');
		await userEvent.click(menus[0]);
		await userEvent.click(await within(document.body).findByText('Edit'));
	},
};

export const EditCustomPage = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await canvas.findByText('Our Team');
		const menus = await canvas.findAllByLabelText('More Actions');
		await userEvent.click(menus[4]);
		await userEvent.click(await within(document.body).findByText('Edit'));
	},
};

export const AddItem = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add item'));
	},
};
