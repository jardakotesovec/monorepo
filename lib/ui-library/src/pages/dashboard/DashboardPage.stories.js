import {http, HttpResponse} from 'msw';
import {expect, userEvent, within} from 'storybook/test';
import {
	getListedReviewMock,
	getOwnReviewAssignmentMock,
} from '@/mockFactories/reviewAssignmentsMock';
import {getSubmissionListItemMock} from '@/mockFactories/submissionMock';
import DashboardPage from './DashboardPage.vue';

const answer = (path, data, meta) =>
	http.get(`*/${path}`, () => HttpResponse.json(meta ? {data, meta} : {data}));
const answerList = (path, data) =>
	answer(path, data, {
		page: 1,
		perPage: 30,
		lastPage: 1,
		total: data.length,
	});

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
const inReview = {
	stage: 'review',
	reviewRound: {
		id: 10,
		round: 1,
		status: 'reviewsOverdue',
		statusText: 'A review is overdue.',
	},
};

const submissions = [
	getSubmissionListItemMock({
		id: 25,
		authorsShort: 'Corino',
		title: 'The influence of lactation on the quantity and quality of milk',
		editors: [],
		notices: [
			{code: 'assignEditor', text: 'No editor is assigned.', isAction: true},
		],
	}),
	getSubmissionListItemMock({
		...inReview,
		id: 24,
		authorsShort: 'Kwantes et al.',
		title: 'The Facets Of Job Satisfaction',
		reviews: {
			active: 9,
			submitted: 4,
			confirmed: 2,
			assignments: statuses.map((status, index) =>
				getListedReviewMock(status, {id: index + 1}),
			),
		},
	}),
	getSubmissionListItemMock({
		...inReview,
		id: 23,
		authorsShort: 'Mwandenga',
		title: 'Signalling Theory Dividends',
		notices: [
			{
				code: 'revisionsSubmitted',
				text: 'Revisions submitted',
				isAction: false,
			},
		],
	}),
	getSubmissionListItemMock({
		id: 22,
		stage: 'copyediting',
		authorsShort: 'Finocchiaro',
		daysInStage: 12,
	}),
	getSubmissionListItemMock({
		id: 21,
		stage: 'production',
		status: 'scheduled',
		authorsShort: 'Al-Khafaji',
		title: 'Yam diseases and its management in Nigeria',
	}),
];

export default {
	title: 'Pages/Dashboard',
	component: DashboardPage,
	parameters: {date: new Date('February 20, 2024 10:00:00')},
};

export const Editorial = {
	args: {list: 'editorial'},
	parameters: {
		msw: {
			handlers: [
				answer('submissionViews', [
					{view: 'active', label: 'Active submissions', count: 5},
					{view: 'review', label: 'All in review stage', count: 2},
				]),
				answer('submissionFilters', {
					sections: [
						{id: 1, label: 'Articles'},
						{id: 2, label: 'Reviews'},
					],
					categories: [],
					issues: [{id: 1, label: 'Vol. 1 No. 1 (2024)'}],
					editors: [{id: 20, label: 'Daniel Barnes'}],
				}),
				answerList('submissions', submissions),
			],
		},
	},
};

export const EditorialFilters = {
	...Editorial,
	play: async ({canvasElement}) => {
		await userEvent.click(
			await within(canvasElement).findByRole('button', {name: 'Filters'}),
		);
		await expect(
			await within(document.body).findByRole('group', {name: /Section/}),
		).toBeVisible();
	},
};

export const MySubmissions = {
	args: {list: 'mySubmissions'},
	parameters: {
		msw: {
			handlers: [
				answer('me/submissionViews', [
					{view: 'active', label: 'Active submissions', count: 2},
				]),
				answerList('me/submissions', [
					getSubmissionListItemMock({
						id: 26,
						isDraft: true,
						title: 'A Draft',
						submittedAt: null,
						can: {viewWorkflow: false},
						notices: [{code: 'incomplete', text: 'Incomplete', isAction: true}],
					}),
					getSubmissionListItemMock({
						...inReview,
						id: 24,
						can: {viewWorkflow: false},
						notices: [
							{
								code: 'revisionsRequested',
								text: 'Revisions have been requested.',
								isAction: true,
							},
						],
					}),
				]),
			],
		},
	},
};

export const ReviewAssignments = {
	args: {list: 'reviewAssignments'},
	parameters: {
		msw: {
			handlers: [
				answer('me/reviewAssignmentViews', [
					{view: 'actionRequired', label: 'Action Required by me', count: 3},
				]),
				answerList('me/reviewAssignments', [
					getOwnReviewAssignmentMock('awaitingResponse', {
						id: 1,
						responseDueDate: '2024-03-01',
						can: {respond: true},
					}),
					getOwnReviewAssignmentMock('reviewOverdue', {
						id: 2,
						submissionId: 20,
						dueDate: '2024-02-15',
						can: {write: true},
					}),
					getOwnReviewAssignmentMock('thanked', {id: 3, submissionId: 21}),
				]),
			],
		},
	},
};
