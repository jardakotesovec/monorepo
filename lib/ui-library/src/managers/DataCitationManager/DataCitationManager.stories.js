import {
	getPublicationHandlers,
	getPublicationMock,
	readOnly,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import DataCitationManager from './DataCitationManager.vue';

export default {
	title: 'Managers/DataCitationManager',
	component: DataCitationManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({dataCitations: []})}},
};

/** For somebody who may not change it */
export const ReadOnly = {
	args: {publication: getPublicationMock({can: readOnly})},
};
