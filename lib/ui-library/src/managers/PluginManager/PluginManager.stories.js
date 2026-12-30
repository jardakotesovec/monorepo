import {within, userEvent} from 'storybook/test';
import {http, HttpResponse} from 'msw';
import {
	getJournalSettingsHandlers,
	journalSettingsMock,
} from '@/mockFactories/journalSettingsMock';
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

/** With a plugin.json that is not valid */
export const Unreadable = {
	parameters: {
		msw: {
			handlers: [
				http.get('*/plugins', () =>
					HttpResponse.json({
						data: journalSettingsMock.plugins,
						meta: {unreadable: ['thesis', 'theses-list']},
					}),
				),
			],
		},
	},
};

export const Settings = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		const menus = await canvas.findAllByLabelText('More Actions');
		await userEvent.click(menus[0]);
		await userEvent.click(await within(document.body).findByText('Settings'));
	},
};
