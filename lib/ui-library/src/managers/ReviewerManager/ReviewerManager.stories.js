import {http, HttpResponse} from 'msw';
import {expect, userEvent, within} from 'storybook/test';
import {getReviewAssignmentMock} from '@/mockFactories/reviewAssignmentsMock';
import {getReviewRoundMock} from '@/mockFactories/reviewRoundsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ReviewerManager from './ReviewerManager.vue';

const statuses = [
	'awaitingResponse',
	'declined',
	'responseOverdue',
	'accepted',
	'reviewOverdue',
	'received',
	'viewed',
	'complete',
	'thanked',
	'cancelled',
	'requestResent',
];

const answer = (path, data, meta) =>
	http.get(`*/submissions/19/${path}`, () =>
		HttpResponse.json(meta ? {data, meta} : {data}),
	);

const candidate = (id, name, {statistics, ...overrides} = {}) => ({
	id,
	name,
	givenName: {en: name.split(' ')[0]},
	familyName: {en: name.split(' ')[1]},
	affiliation: {en: 'Utrecht University'},
	biography: {en: '<p>Writes about arguments.</p>'},
	orcid: null,
	isOrcidVerified: false,
	interests: ['logic'],
	profileImageUrl: null,
	editorialNotes: null,
	statistics: {
		activeReviews: 1,
		completedReviews: 5,
		declinedReviews: 0,
		cancelledReviews: 0,
		averageDaysToComplete: 14,
		averageRating: 4,
		lastAssignedAt: '2024-01-10T09:00:00+00:00',
		...statistics,
	},
	isAssigned: false,
	reviewedPreviousRound: false,
	knowsAuthors: false,
	sharesAffiliation: false,
	...overrides,
});

export default {
	title: 'Managers/ReviewerManager',
	component: ReviewerManager,
	args: {
		submission: getSubmissionMock({stage: 'review'}),
		stage: 'review',
		reviewRound: getReviewRoundMock(),
	},
	parameters: {
		msw: {
			handlers: [
				answer(
					'reviewAssignments',
					statuses.map((status, i) =>
						getReviewAssignmentMock(status, {
							id: i + 1,
							reviewer: {id: i + 1, name: `Reviewer (${status})`},
							hasCompetingInterests: status === 'accepted',
						}),
					),
				),
				answer('reviewRounds/10', getReviewRoundMock()),
				answer('reviewerSuggestions', []),
				answer('publications/20/contributors', [
					{id: 1, name: 'John Woods', affiliations: []},
				]),
				answer(
					'reviewerCandidates',
					[
						candidate(30, 'Paul Hudson'),
						candidate(31, 'Aisla McCrae', {
							isAssigned: true,
							sharesAffiliation: true,
							statistics: {
								completedReviews: 0,
								averageRating: null,
								averageDaysToComplete: null,
							},
						}),
					],
					{page: 1, perPage: 30, lastPage: 1, total: 2},
				),
			],
		},
	},
};

/** A reviewer in each state */
export const EveryStatus = {};

export const AddReviewer = {
	play: async ({canvasElement}) => {
		const user = userEvent.setup();
		await user.click(
			await within(canvasElement).findByRole('button', {name: 'Add Reviewer'}),
		);
		const panel = await within(document.body).findByRole('dialog');
		await expect(await within(panel).findByText('Paul Hudson')).toBeVisible();
	},
};

/** Somebody who can read the reviews, but not manage them */
export const WithoutActions = {
	args: {
		reviewRound: getReviewRoundMock({
			can: {assignReviewer: false, createReviewer: false},
		}),
	},
	parameters: {
		msw: {
			handlers: [
				answer('reviewAssignments', [
					getReviewAssignmentMock('received', {
						availableActions: [],
						can: {update: false, editReview: false},
					}),
				]),
			],
		},
	},
};
