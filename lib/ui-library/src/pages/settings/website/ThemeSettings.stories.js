import {getSiteHandlers} from '@/mockFactories/siteMock';
import ThemeSettings from './ThemeSettings.vue';

export default {
	title: 'Pages/ThemeSettings',
	component: ThemeSettings,
	parameters: {
		msw: {handlers: getSiteHandlers('themes', 'plugins/eidos/settings')},
	},
};

export const Default = {};
