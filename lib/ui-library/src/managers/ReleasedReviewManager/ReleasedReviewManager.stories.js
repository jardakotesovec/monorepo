import {http, HttpResponse} from 'msw';
import {
	getReviewMock,
	reviewFormMock,
} from '@/mockFactories/reviewAssignmentsMock';
import {getReviewRoundMock} from '@/mockFactories/reviewRoundsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ReleasedReviewManager from './ReleasedReviewManager.vue';

const {recommendation, comments} = getReviewMock();
const review = {
	reviewRoundId: 10,
	round: 1,
	submittedAt: '2024-02-13T09:00:00+00:00',
	recommendation,
};

export default {
	title: 'Managers/ReleasedReviewManager',
	component: ReleasedReviewManager,
	args: {
		submission: getSubmissionMock({stage: 'review'}),
		stage: 'review',
		reviewRound: getReviewRoundMock(),
	},
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissions/19/reviews', () =>
					HttpResponse.json({
						data: [
							{
								...review,
								id: 1,
								reviewerName: 'Julie Janssen',
								comments: comments.filter(({isForAuthor}) => isForAuthor),
								form: null,
							},
							{
								...review,
								id: 2,
								reviewerName: 'Paul Hudson',
								comments: [],
								form: {
									...reviewFormMock,
									questions: reviewFormMock.questions.filter(
										({isForAuthor}) => isForAuthor,
									),
								},
							},
						],
					}),
				),
			],
		},
	},
};

/** What an author can read: open reviews, one of them with a form */
export const Default = {};
