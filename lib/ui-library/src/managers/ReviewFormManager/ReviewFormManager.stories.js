import {within, userEvent} from 'storybook/test';
import {
	getWorkflowSettingsHandlers,
	workflowSettingsMock,
} from '@/mockFactories/workflowSettingsMock';
import ReviewFormElementManager from './ReviewFormElementManager.vue';
import ReviewFormManager from './ReviewFormManager.vue';
import ReviewFormPreview from './ReviewFormPreview.vue';

export default {
	title: 'Managers/ReviewFormManager',
	component: ReviewFormManager,
	parameters: {
		msw: {
			handlers: getWorkflowSettingsHandlers(
				'reviewForms',
				'reviewForms/:id/elements',
			),
		},
	},
};

export const Default = {};

export const CreateForm = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByText('Create Review Form'),
		);
	},
};

export const Elements = {
	render: () => ({
		components: {ReviewFormElementManager},
		template: '<ReviewFormElementManager :review-form-id="1" />',
	}),
};

export const Preview = {
	render: () => ({
		components: {ReviewFormPreview},
		setup: () => ({reviewForm: workflowSettingsMock.reviewForms[0]}),
		template: '<ReviewFormPreview :review-form="reviewForm" />',
	}),
};
