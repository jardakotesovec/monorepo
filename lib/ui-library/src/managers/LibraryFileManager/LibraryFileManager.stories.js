import {within, userEvent} from 'storybook/test';
import {getWorkflowSettingsHandlers} from '@/mockFactories/workflowSettingsMock';
import {getEditingHandlers, submission} from '@/mockFactories/editingMock';
import LibraryFileManager from './LibraryFileManager.vue';

export default {
	title: 'Managers/LibraryFileManager',
	component: LibraryFileManager,
	parameters: {msw: {handlers: getWorkflowSettingsHandlers('libraryFiles')}},
};

export const Default = {};

export const AddFile = {
	play: async ({canvasElement}) => {
		await userEvent.click(await within(canvasElement).findByText('Add a file'));
	},
};

export const OfSubmission = {
	args: {submissionId: submission.id},
	parameters: {msw: {handlers: getEditingHandlers()}},
};
