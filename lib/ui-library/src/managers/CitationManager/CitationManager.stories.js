import {
	getPublicationHandlers,
	getPublicationMock,
	readOnly,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import CitationManager from './CitationManager.vue';

export default {
	title: 'Managers/CitationManager',
	component: CitationManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({citations: []})}},
};

/** For somebody who may not change it */
export const ReadOnly = {
	args: {publication: getPublicationMock({can: readOnly})},
};
