import {http, HttpResponse} from 'msw';
import {
	getPublicationHandlers,
	getPublicationMock,
	mediaFiles,
} from '@/mockFactories/publicationMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import {getWizardMock} from '@/mockFactories/wizardMock';
import SubmissionWizardPage from './SubmissionWizardPage.vue';

const answer = (path, data, meta) =>
	http.get(`*/${path}`, () => HttpResponse.json({data, meta}));

const article = {id: 1, name: {en: 'Article Text'}, isDependent: false};
const submissionFile = {
	...mediaFiles[0],
	fileStage: 'submission',
	name: {en: 'Manuscript.pdf'},
	mimeType: 'application/pdf',
	genreId: 1,
	genre: article,
};

const show = (wizard, publication) => ({
	parameters: {
		msw: {
			handlers: [
				answer('submissions/19/files', [submissionFile], {
					canAddTo: ['submission'],
				}),
				...getPublicationHandlers({
					publication: getPublicationMock(publication),
				}),
				answer(
					'submissions/19',
					getSubmissionMock({isDraft: true, can: {submit: true}}),
				),
				answer('submissions/19/wizard', getWizardMock(wizard)),
				answer('submissions/19/reviewerSuggestions', []),
				answer('genres', [article, {id: 2, name: {en: 'Data Set'}}]),
				http.patch('*/submissions/19', () =>
					HttpResponse.json({
						data: getSubmissionMock({isDraft: true, can: {submit: true}}),
					}),
				),
				http.patch('*/submissions/19/publications/20', () =>
					HttpResponse.json({data: getPublicationMock(publication)}),
				),
			],
		},
	},
});

export default {
	title: 'Pages/SubmissionWizard',
	component: SubmissionWizardPage,
	args: {submissionId: 19},
};

export const Files = show();

export const Details = show({step: 'details'});

export const Review = show({step: 'review'});

/** The last step says what is missing, and nothing can be submitted yet. */
export const ReviewWithProblems = show(
	{
		step: 'review',
		canSubmit: false,
		problems: [
			{
				step: 'details',
				property: 'abstract',
				locale: 'en',
				message: 'This field is required.',
			},
		],
	},
	{abstract: {}},
);
