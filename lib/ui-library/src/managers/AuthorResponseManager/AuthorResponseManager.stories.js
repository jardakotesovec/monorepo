import {http, HttpResponse} from 'msw';
import {getReviewRoundMock} from '@/mockFactories/reviewRoundsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import AuthorResponseManager from './AuthorResponseManager.vue';
import AuthorResponseRequestManager from './AuthorResponseRequestManager.vue';

const requested = {
	authors: [{id: 5, name: 'John Woods'}],
	requestedAt: '2024-02-15T09:00:00+00:00',
	submittedAt: null,
	submittedBy: null,
	isConfirmed: false,
};
const submitted = {
	...requested,
	submittedAt: '2024-02-17T09:00:00+00:00',
	submittedBy: 'John Woods',
};

export default {
	title: 'Managers/AuthorResponseManager',
	component: AuthorResponseManager,
	args: {submission: getSubmissionMock({stage: 'review'}), stage: 'review'},
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissions/19/reviewRounds/10/authorResponse', () =>
					HttpResponse.json({
						data: {
							id: 1,
							reviewRoundId: 10,
							text: {en: '<p>We agree with all of it.</p>'},
							contributors: [{id: 1, name: 'John Woods'}],
							submittedBy: 'John Woods',
							submittedById: 5,
							submittedAt: submitted.submittedAt,
							isConfirmed: false,
							confirmedAt: null,
							can: {
								update: true,
								delete: true,
								confirm: true,
								revertConfirmation: false,
							},
						},
					}),
				),
			],
		},
	},
};

/** The editors have asked the authors to answer the reviews. */
export const ForAuthorRequested = {
	args: {
		reviewRound: getReviewRoundMock({
			authorResponse: requested,
			can: {submitAuthorResponse: true},
		}),
	},
};

export const ForAuthorSubmitted = {
	args: {reviewRound: getReviewRoundMock({authorResponse: submitted})},
};

const forEditor = (args) => ({
	components: {AuthorResponseRequestManager},
	setup: () => ({args}),
	template: '<AuthorResponseRequestManager v-bind="args" />',
});

export const ForEditorBeforeRequest = {
	render: forEditor,
	args: {
		reviewRound: getReviewRoundMock({
			authorResponse: {...requested, requestedAt: null},
			can: {requestAuthorResponse: true},
		}),
	},
};

/** The accounts of all authors are disabled, or their role has ended. */
export const ForEditorWithoutAuthors = {
	render: forEditor,
	args: {
		reviewRound: getReviewRoundMock({
			authorResponse: {...requested, authors: [], requestedAt: null},
		}),
	},
};

export const ForEditorSubmitted = {
	render: forEditor,
	args: {reviewRound: getReviewRoundMock({authorResponse: submitted})},
};
