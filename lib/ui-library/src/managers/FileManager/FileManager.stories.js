import {
	getEditingHandlers,
	getFileMock,
	submission,
} from '@/mockFactories/editingMock';
import FileManager from './FileManager.vue';

export default {
	title: 'Managers/FileManager',
	component: FileManager,
	args: {submission, namespace: 'FINAL_DRAFT_FILES', stage: 'copyediting'},
	parameters: {msw: {handlers: getEditingHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getEditingHandlers({files: []})}},
};

/** To choose files with boxes, e.g. those for a reviewer */
export const Pick = {
	args: {canPick: true, selectedFiles: [getFileMock()]},
};
