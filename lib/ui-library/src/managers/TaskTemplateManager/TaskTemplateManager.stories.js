import {within, userEvent} from 'storybook/test';
import {getWorkflowSettingsHandlers} from '@/mockFactories/workflowSettingsMock';
import TaskTemplateManager from './TaskTemplateManager.vue';

export default {
	title: 'Managers/TaskTemplateManager',
	component: TaskTemplateManager,
	parameters: {
		msw: {
			handlers: getWorkflowSettingsHandlers(
				'taskTemplates/variables',
				'taskTemplates',
				'userGroups',
			),
		},
	},
};

export const Default = {};

export const AddNewTemplate = {
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);

		await userEvent.click(
			await canvas.findByRole('button', {
				name: 'Add template: Submission Stage',
			}),
		);
	},
};
