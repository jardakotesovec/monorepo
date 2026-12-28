import {within, userEvent} from 'storybook/test';
import {getWorkflowSettingsHandlers} from '@/mockFactories/workflowSettingsMock';
import ManageEmailsPage from './ManageEmailsPage.vue';

export default {
	title: 'Pages/ManageEmailsPage',
	component: ManageEmailsPage,
	parameters: {
		msw: {
			handlers: getWorkflowSettingsHandlers(
				'emails',
				'emailTemplates',
				'userGroups',
			),
		},
	},
};

export const Default = {};

export const Templates = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByRole('button', {
				name: 'Edit: Review Request',
			}),
		);
	},
};
