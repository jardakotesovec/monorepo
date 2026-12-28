import {within, userEvent} from 'storybook/test';
import {getOfficeHandlers} from '@/mockFactories/officeMock';
import IssueManager from './IssueManager.vue';

export default {
	title: 'Managers/IssueManager',
	component: IssueManager,
	parameters: {
		msw: {handlers: getOfficeHandlers('issues', 'issueContents')},
	},
};

export const FutureIssues = {args: {isPublished: false}};

export const BackIssues = {args: {isPublished: true}};

export const AddIssue = {
	args: {isPublished: false},
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Create Issue'));
	},
};

export const EditIssue = {
	args: {isPublished: false},
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByRole('button', {name: /Vol\. 1/}));
	},
};
