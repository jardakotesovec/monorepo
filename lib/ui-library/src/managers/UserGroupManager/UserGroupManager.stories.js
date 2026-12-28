import {peopleHandlers} from '@/mockFactories/peopleMock';
import UserGroupManager from './UserGroupManager.vue';

export default {
	title: 'Managers/UserGroupManager',
	component: UserGroupManager,
	parameters: {msw: {handlers: peopleHandlers}},
};

export const Default = {};
