import {within, userEvent} from 'storybook/test';
import {getJournalSettingsHandlers} from '@/mockFactories/journalSettingsMock';
import ContributorRoleManager from './ContributorRoleManager.vue';

export default {
	title: 'Managers/ContributorRoleManager',
	component: ContributorRoleManager,
	parameters: {msw: {handlers: getJournalSettingsHandlers('contributorRoles')}},
};

export const Default = {};

export const AddRole = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Add Role'));
	},
};
