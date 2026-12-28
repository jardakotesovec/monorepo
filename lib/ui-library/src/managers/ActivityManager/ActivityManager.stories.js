import {getEditingHandlers, submission} from '@/mockFactories/editingMock';
import ActivityManager from './ActivityManager.vue';

export default {
	title: 'Managers/ActivityManager',
	component: ActivityManager,
	args: {submission, path: `submissions/${submission.id}/activity`},
	parameters: {msw: {handlers: getEditingHandlers()}},
};

export const Default = {};
