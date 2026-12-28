import {http, HttpResponse} from 'msw';
import {onMounted} from 'vue';
import {expect, userEvent, within} from 'storybook/test';
import {useModal} from '@/composables/useModal';
import {getEditingHandlers} from '@/mockFactories/editingMock';
import {
	getReviewAssignmentMock,
	getReviewMock,
} from '@/mockFactories/reviewAssignmentsMock';
import {getReviewRoundMock} from '@/mockFactories/reviewRoundsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import WorkflowPage from './WorkflowPage.vue';

const answer = (path, data) =>
	http.get(`*/submissions/19${path}`, () => HttpResponse.json({data}));

const decision = (type, label, obstacle = null) => ({
	type,
	label,
	description: '',
	isRecommendation: false,
	obstacle,
});

const handlers = ({submission, rounds = [], possible = [], decisions = []}) => [
	answer('', submission),
	answer('/reviewRounds', rounds),
	answer('/possibleDecisions', possible),
	answer('/decisions', decisions),
	answer('/letters', []),
	answer('/publications/20', {
		...submission.publications[0],
		can: {update: true, publish: true, unpublish: false},
	}),
	answer('/reviewAssignments', [
		getReviewAssignmentMock('accepted', {id: 1}),
		getReviewAssignmentMock('received', {id: 2}),
	]),
	answer('/reviews', [getReviewMock({comments: [], form: null})]),
	...getEditingHandlers(),
];

export default {
	title: 'Pages/Workflow',
	component: WorkflowPage,
	args: {submissionId: 19, list: 'editorial'},
	parameters: {date: new Date('February 20, 2024 10:00:00')},
	render: (args) => ({
		setup() {
			const {openSideModal} = useModal();
			const open = () => openSideModal(WorkflowPage, args);
			onMounted(open);
			return {open};
		},
		template:
			'<button type="button" @click="open">Open the submission</button>',
	}),
};

export const SubmissionStage = {
	parameters: {
		msw: {
			handlers: handlers({
				submission: getSubmissionMock(),
				possible: [
					decision('sendToReview', 'Send for Review'),
					decision('skipReview', 'Accept and Skip Review'),
					decision('initialDecline', 'Decline Submission'),
				],
			}),
		},
	},
};

const round = getReviewRoundMock({
	status: 'pendingReviews',
	statusText: 'Awaiting responses from reviewers.',
	reviews: {active: 2, submitted: 1, confirmed: 0, required: 2},
});

export const ReviewStage = {
	parameters: {
		msw: {
			handlers: handlers({
				submission: getSubmissionMock({stage: 'review', reviewRound: round}),
				rounds: [round],
				possible: [
					decision('requestRevisions', 'Request Revisions'),
					decision('accept', 'Accept Submission'),
					decision('cancelReviewRound', 'Cancel Review Round', {
						code: 'review_in_progress',
						message:
							'Can only cancel review round if no reviewer has submitted a review.',
					}),
					decision('decline', 'Decline Submission'),
				],
			}),
		},
	},
};

export const TooFewReviews = {
	...ReviewStage,
	play: async () => {
		const body = within(document.body);
		await userEvent.click(
			await body.findByRole('button', {name: 'Accept Submission'}),
		);
		await expect(
			await body.findByRole('button', {name: 'Yes, Continue'}),
		).toBeVisible();
	},
};

export const Author = {
	args: {list: 'mySubmissions'},
	parameters: {
		msw: {
			handlers: handlers({
				submission: getSubmissionMock({
					stage: 'review',
					reviewRound: round,
					stages: ['submission', 'review', 'copyediting', 'production'].map(
						(stage) => ({stage, can: {view: true, viewWorkflow: false}}),
					),
					can: {
						update: false,
						delete: false,
						createVersion: false,
						sendToEditor: false,
						viewWorkflow: false,
						follow: true,
						viewActivityLog: false,
						changeLanguage: false,
					},
				}),
				rounds: [{...round, reviews: null, can: {}}],
			}),
		},
	},
};
