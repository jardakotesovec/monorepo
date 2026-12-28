import {peopleHandlers} from '@/mockFactories/peopleMock';
import UserInvitationManager from './UserInvitationManager.vue';

export default {
	title: 'Managers/UserInvitationManager',
	component: UserInvitationManager,
	parameters: {msw: {handlers: peopleHandlers}},
};

export const Default = {};
