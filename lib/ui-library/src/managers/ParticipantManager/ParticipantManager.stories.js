import {getEditingHandlers, submission} from '@/mockFactories/editingMock';
import ParticipantManager from './ParticipantManager.vue';

export default {
	title: 'Managers/ParticipantManager',
	component: ParticipantManager,
	args: {submission, stage: 'copyediting'},
	parameters: {msw: {handlers: getEditingHandlers()}},
	decorators: [() => ({template: '<div style="width: 20rem"><story/></div>'})],
};

export const Default = {};
