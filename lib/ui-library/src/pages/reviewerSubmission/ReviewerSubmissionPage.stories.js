import {http, HttpResponse} from 'msw';
import {
	getOwnReviewMock,
	reviewFormMock,
} from '@/mockFactories/reviewAssignmentsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ReviewerSubmissionPage from './ReviewerSubmissionPage.vue';

const answer = (path, data) =>
	http.get(`*/${path}`, () => HttpResponse.json({data}));

const show = (review) => ({
	parameters: {
		msw: {
			handlers: [
				answer('me/reviewAssignments/1', review),
				answer('me/reviewAssignments', [{id: 1}]),
				http.get('*/submissions/19/files', () =>
					HttpResponse.json({
						data: [],
						meta: {canAddTo: ['reviewAttachment'], languages: ['en']},
					}),
				),
				answer('submissions/19/tasks', []),
				answer(
					'submissions/19',
					getSubmissionMock({stage: 'review', authors: null}),
				),
			],
		},
	},
});

const writing = {
	can: {respond: false, write: true},
	step: 3,
	competingInterests: {policy: {}, isAnswered: true, text: null},
};

export default {
	title: 'Pages/ReviewerSubmission',
	component: ReviewerSubmissionPage,
	args: {submissionId: '19', reviewId: '1'},
};

/** Step 1, with an earlier review of the same reviewer */
export const Request = show(
	getOwnReviewMock('awaitingResponse', {
		round: 2,
		can: {respond: true, write: false},
		needsPrivacyConsent: true,
		previousReviews: [
			{
				id: 2,
				round: 1,
				declinedAt: null,
				submittedAt: '2024-01-02T09:00:00+00:00',
			},
		],
	}),
);

/** The journal asks neither about competing interests nor for a consent. */
export const RequestWithoutQuestions = show(
	getOwnReviewMock('awaitingResponse', {
		can: {respond: true, write: false},
		competingInterests: {policy: {}, isAnswered: false, text: null},
		files: null,
	}),
);

export const Guidelines = show(
	getOwnReviewMock('accepted', {...writing, step: 2}),
);

export const Review = show(getOwnReviewMock('accepted', writing));

export const ReviewWithForm = show(
	getOwnReviewMock('accepted', {...writing, form: reviewFormMock}),
);

export const Submitted = show(
	getOwnReviewMock('submitted', {
		step: 4,
		submittedAt: '2024-02-13T09:00:00+00:00',
		commentForAuthor: '<p>The analysis is careful.</p>',
	}),
);

/** The submission moved on before the review was submitted. */
export const Closed = show(getOwnReviewMock('closed', {step: 2}));

export const Declined = show({
	id: 1,
	submissionId: 19,
	title: 'Finocchiaro: Arguments About Arguments',
	status: 'declined',
	answeredAt: '2024-01-15T09:00:00+00:00',
	can: {respond: false, write: false},
});
