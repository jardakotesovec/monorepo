import {getSiteHandlers} from '@/mockFactories/siteMock';
import AdminPage from './AdminPage.vue';

export default {
	title: 'Pages/AdminPage',
	component: AdminPage,
	parameters: {msw: {handlers: getSiteHandlers('system')}},
};

export const Default = {};
