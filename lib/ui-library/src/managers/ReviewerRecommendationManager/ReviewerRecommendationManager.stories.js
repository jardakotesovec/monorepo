import {within, userEvent} from 'storybook/test';
import {getWorkflowSettingsHandlers} from '@/mockFactories/workflowSettingsMock';
import ReviewerRecommendationManager from './ReviewerRecommendationManager.vue';

export default {
	title: 'Managers/ReviewerRecommendationManager',
	component: ReviewerRecommendationManager,
	parameters: {
		msw: {handlers: getWorkflowSettingsHandlers('reviewerRecommendations')},
	},
};

export const Default = {};

export const AddRecommendation = {
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByText('Add Recommendation'),
		);
	},
};
