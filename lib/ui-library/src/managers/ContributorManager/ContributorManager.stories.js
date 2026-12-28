import {
	getPublicationHandlers,
	getPublicationMock,
	readOnly,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ContributorManager from './ContributorManager.vue';

export default {
	title: 'Managers/ContributorManager',
	component: ContributorManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({contributors: []})}},
};

/** For somebody who may not change it */
export const ReadOnly = {
	args: {publication: getPublicationMock({can: readOnly})},
};
