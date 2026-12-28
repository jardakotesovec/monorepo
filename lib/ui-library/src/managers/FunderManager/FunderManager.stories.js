import {
	getPublicationHandlers,
	getPublicationMock,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import FunderManager from './FunderManager.vue';

export default {
	title: 'Managers/FunderManager',
	component: FunderManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({funders: []})}},
};

/** For somebody who may not change it */
export const ReadOnly = {
	args: {submission: getSubmissionMock({can: {updateFunders: false}})},
};
