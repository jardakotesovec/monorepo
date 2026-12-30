const recommendations = [
	{id: 1, title: {en: 'Accept Submission'}, type: 'approved'},
	{id: 2, title: {en: 'Revisions Required'}, type: 'revisionsRequested'},
	{id: 3, title: {en: 'Decline Submission'}, type: 'notApproved'},
];

const answered = {answeredAt: '2024-01-15T09:00:00+00:00'};
const submitted = {
	...answered,
	submittedAt: '2024-02-13T09:00:00+00:00',
	recommendation: recommendations[0],
};
const confirmed = {...submitted, confirmedAt: '2024-02-15T09:00:00+00:00'};

const ListedReviews = {
	awaitingResponse: {responseDueDate: '2024-03-01'},
	declined: answered,
	responseOverdue: {responseDueDate: '2024-02-10'},
	accepted: answered,
	reviewOverdue: {...answered, dueDate: '2024-02-15'},
	received: submitted,
	viewed: submitted,
	complete: confirmed,
	thanked: confirmed,
	cancelled: {cancelledAt: '2024-02-10T09:00:00+00:00'},
	requestResent: {responseDueDate: '2024-03-05'},
};

const writing = ['edit', 'cancel', 'editReview', 'message'];
const reading = ['edit', 'cancel', 'editReview', 'rate', 'export', 'message'];

/** What an editor can do, by status */
const Actions = {
	awaitingResponse: ['edit', 'unassign', 'answer', 'editReview', 'message'],
	declined: ['resend', 'message'],
	responseOverdue: ['edit', 'unassign', 'remind', 'answer', 'message'],
	accepted: writing,
	reviewOverdue: [...writing, 'remind'],
	received: [...reading, 'markAsViewed', 'confirm'],
	viewed: [...reading, 'confirm'],
	complete: [...reading, 'sendToOrcid', 'revertConfirmation', 'thank'],
	thanked: [...reading, 'revertConfirmation'],
	cancelled: ['reinstate', 'message'],
	requestResent: ['edit', 'unassign', 'answer', 'editReview', 'message'],
};

/** An entry of `GET submissions/{id}/reviewAssignments`, for editors */
export function getReviewAssignmentMock(status, {reviewer, ...overrides} = {}) {
	const dates = ListedReviews[status];

	return {
		id: 1,
		submissionId: 19,
		reviewRoundId: 10,
		stage: 'review',
		round: 1,
		reviewer: {
			id: 10,
			name: 'Julie Janssen',
			affiliation: {en: 'Utrecht University'},
			orcid: null,
			isOrcidVerified: false,
			can: {impersonate: true, viewEditorialNotes: true},
			...reviewer,
		},
		status,
		reviewMethod: 'anonymous',
		isReviewPubliclyVisible: false,
		reviewFormId: null,
		fileIds: [],
		assignedAt: '2024-01-10T09:00:00+00:00',
		responseDueDate: '2024-02-10',
		dueDate: '2024-03-10',
		remindedAt: null,
		wasRemindedAutomatically: false,
		answeredAt: null,
		isDeclined: status === 'declined',
		cancelledAt: null,
		submittedAt: null,
		confirmedAt: null,
		thankedAt: status === 'thanked' ? '2024-02-16T09:00:00+00:00' : null,
		isConfirmed: ['complete', 'thanked'].includes(status),
		recommendation: null,
		hasCompetingInterests: false,
		rating: null,
		availableActions: Actions[status],
		can: {update: true, editReview: true},
		...dates,
		...overrides,
	};
}

export const reviewFormMock = {
	id: 3,
	title: {en: 'Questions for articles'},
	description: {en: '<p>Please answer all of them.</p>'},
	questions: [
		{
			id: 1,
			type: 'textarea',
			question: {en: '<p>What is the main result?</p>'},
			description: {},
			isRequired: true,
			isForAuthor: true,
			options: null,
			answer: 'That arguments can be about arguments.',
		},
		{
			id: 2,
			type: 'checkboxes',
			question: {en: '<p>What is good?</p>'},
			description: {en: '<p>You can choose more than one.</p>'},
			isRequired: false,
			isForAuthor: true,
			options: [
				{value: 0, label: {en: 'Methods'}},
				{value: 1, label: {en: 'Figures'}},
				{value: 2, label: {en: 'Language'}},
			],
			answer: [0, 2],
		},
		{
			id: 3,
			type: 'text',
			question: {en: '<p>Anything for the editors only?</p>'},
			description: {},
			isRequired: false,
			isForAuthor: false,
			options: null,
			answer: null,
		},
	],
};

/** `GET submissions/{id}/reviewAssignments/{id}/review` */
export function getReviewMock(overrides = {}) {
	return {
		reviewAssignmentId: 1,
		isSubmitted: true,
		recommendation: recommendations[0],
		recommendations,
		comments: [
			{
				id: 1,
				text: '<p>The analysis is careful and full of insight.</p>',
				isForAuthor: true,
				postedAt: '2024-02-13T09:00:00+00:00',
			},
			{
				id: 2,
				text: '<p>Happy to review a revised version.</p>',
				isForAuthor: false,
				postedAt: '2024-02-13T09:00:00+00:00',
			},
		],
		form: null,
		competingInterests: {isAnswered: true, text: null},
		lastModifiedBy: null,
		lastModifiedAt: null,
		...overrides,
	};
}

/** An entry of `reviews.assignments` in the list of submissions, seen on 2024-02-20 */
export function getListedReviewMock(status, overrides = {}) {
	return {
		id: 1,
		reviewer: {id: 10, name: 'Julie Janssen'},
		status,
		reviewMethod: 'anonymous',
		assignedAt: '2024-01-10T09:00:00+00:00',
		answeredAt: null,
		responseDueDate: '2024-02-10',
		dueDate: '2024-03-10',
		submittedAt: null,
		confirmedAt: null,
		cancelledAt: null,
		recommendation: null,
		...ListedReviews[status],
		...overrides,
	};
}

/** An entry of `GET me/reviewAssignments`, the list of a reviewer */
export function getOwnReviewAssignmentMock(status, {can, ...overrides} = {}) {
	return {
		id: 1,
		submissionId: 19,
		stage: 'review',
		round: 1,
		title: 'Finocchiaro: Arguments About Arguments',
		reviewMethod: 'anonymous',
		status,
		isOverdue: ['responseOverdue', 'reviewOverdue'].includes(status),
		assignedAt: '2024-01-10T09:00:00+00:00',
		responseDueDate: '2024-02-10',
		dueDate: '2024-03-10',
		answeredAt: null,
		submittedAt: null,
		can: {respond: false, write: false, ...can},
		...overrides,
	};
}

/** `GET me/reviewAssignments/{id}`, all that the page of the reviewer shows */
export function getOwnReviewMock(status, {submission, ...overrides} = {}) {
	return {
		...getOwnReviewAssignmentMock(status),
		step: 1,
		submission: {
			title: 'Finocchiaro: Arguments About Arguments',
			abstract: {en: '<p>Arguments can be about other arguments.</p>'},
			section: {en: 'Articles'},
			keywords: {en: [{name: 'logic'}, {name: 'debate'}]},
			subjects: {},
			disciplines: {},
			authors: null,
			fundingStatement: null,
			supportingAgencies: null,
			dataAvailability: null,
			dataCitations: null,
			...submission,
		},
		guidelines: {en: '<p>Be fair and be specific.</p>'},
		competingInterests: {
			policy: {en: '<p>Tell us of anything that may influence you.</p>'},
			isAnswered: false,
			text: null,
		},
		needsPrivacyConsent: false,
		isReviewPubliclyVisible: false,
		commentForAuthor: null,
		commentForEditor: null,
		form: null,
		recommendation: null,
		recommendations,
		files: [],
		attachments: [],
		previousReviews: [],
		...overrides,
	};
}
