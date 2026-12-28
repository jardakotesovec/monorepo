import {within, userEvent} from 'storybook/test';
import {peopleHandlers} from '@/mockFactories/peopleMock';
import UserAccessManager from './UserAccessManager.vue';

export default {
	title: 'Managers/UserAccessManager',
	component: UserAccessManager,
	parameters: {msw: {handlers: peopleHandlers}},
};

export const Default = {};

export const ActionsOfUser = {
	play: async ({canvasElement}) => {
		const [first] = await within(canvasElement).findAllByRole('button', {
			name: /Barnes/,
		});
		await userEvent.click(first);
	},
};
