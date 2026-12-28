import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import PluginManager from './PluginManager.vue';

export default {
	title: 'Managers/PluginManager',
	component: PluginManager,
	parameters: {
		msw: {
			handlers: getJournalSettingsHandlers(
				'plugins/greeting/settings',
				'plugins',
			),
		},
	},
};

export const Default = {};

export const Settings = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const menus = await canvas.findAllByLabelText('More Actions');
		await userEvent.click(menus[0]);
		await userEvent.click(await within(document.body).findByText('Settings'));
	},
};
