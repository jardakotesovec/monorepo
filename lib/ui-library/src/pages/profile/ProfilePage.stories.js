import {peopleHandlers} from '@/mockFactories/peopleMock';
import ProfilePage from './ProfilePage.vue';

export default {
	title: 'Pages/ProfilePage',
	component: ProfilePage,
	parameters: {msw: {handlers: peopleHandlers}},
};

export const Default = {};
