import {userEvent, within} from 'storybook/test';
import {getSiteHandlers} from '@/mockFactories/siteMock';
import SiteLanguageManager from './SiteLanguageManager.vue';

export default {
	title: 'Managers/SiteLanguageManager',
	component: SiteLanguageManager,
	parameters: {msw: {handlers: getSiteHandlers('languages')}},
};

export const Default = {};

export const InstallLanguages = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Install Locale'));
	},
};
