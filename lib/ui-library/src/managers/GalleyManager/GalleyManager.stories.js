import {
	getPublicationHandlers,
	getPublicationMock,
	readOnly,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import GalleyManager from './GalleyManager.vue';

export default {
	title: 'Managers/GalleyManager',
	component: GalleyManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({galleys: []})}},
};

/** For somebody who may not change it */
export const ReadOnly = {
	args: {publication: getPublicationMock({can: readOnly})},
};
