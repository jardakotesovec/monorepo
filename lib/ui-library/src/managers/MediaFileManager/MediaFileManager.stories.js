import {
	getPublicationHandlers,
	getPublicationMock,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import MediaFileManager from './MediaFileManager.vue';

export default {
	title: 'Managers/MediaFileManager',
	component: MediaFileManager,
	args: {submission: getSubmissionMock(), publication: getPublicationMock()},
	parameters: {msw: {handlers: getPublicationHandlers()}},
};

export const Default = {};

export const Empty = {
	parameters: {msw: {handlers: getPublicationHandlers({mediaFiles: []})}},
};
