import {
	decision,
	getEditingHandlers,
	submission,
} from '@/mockFactories/editingMock';
import DecisionPage from './DecisionPage.vue';

export default {
	title: 'Pages/DecisionPage',
	component: DecisionPage,
	args: {submissionId: submission.id, decisionType: 'accept'},
	parameters: {msw: {handlers: getEditingHandlers()}},
};

export const Default = {};

/** Nobody is told, and there are no files to choose. */
export const WithoutSteps = {
	parameters: {
		msw: {
			handlers: getEditingHandlers({
				decision: {...decision, fee: null, letters: {}, files: null},
			}),
		},
	},
};
