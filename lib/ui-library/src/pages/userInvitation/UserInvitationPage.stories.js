import {peopleHandlers} from '@/mockFactories/peopleMock';
import UserInvitationPage from './UserInvitationPage.vue';

export default {
	title: 'Pages/UserInvitationPage',
	component: UserInvitationPage,
	parameters: {msw: {handlers: peopleHandlers}},
};

export const Default = {};

export const EditInvitation = {args: {invitationId: '1'}};

export const EditUser = {args: {userId: '2'}};
