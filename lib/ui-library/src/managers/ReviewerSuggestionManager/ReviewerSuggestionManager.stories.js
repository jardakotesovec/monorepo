import {http, HttpResponse} from 'msw';
import {getReviewRoundMock} from '@/mockFactories/reviewRoundsMock';
import {getSubmissionMock} from '@/mockFactories/submissionMock';
import ReviewerSuggestionManager from './ReviewerSuggestionManager.vue';

const suggest = (id, givenName, familyName, outcome) => ({
	id,
	name: `${givenName} ${familyName}`,
	givenName: {en: givenName},
	familyName: {en: familyName},
	affiliation: {en: 'Utrecht University'},
	suggestionReason: {en: `<p>${givenName} knows a lot about arguments.</p>`},
	email: `${givenName.toLowerCase()}@mailinator.com`,
	orcid: null,
	outcome: {approvedAt: null, account: null, ...outcome},
	can: {update: false, delete: false},
});

export default {
	title: 'Managers/ReviewerSuggestionManager',
	component: ReviewerSuggestionManager,
	args: {
		submission: getSubmissionMock({stage: 'review'}),
		stage: 'review',
		reviewRound: getReviewRoundMock(),
	},
	parameters: {
		msw: {
			handlers: [
				http.get('*/submissions/19/reviewerSuggestions', () =>
					HttpResponse.json({
						data: [
							suggest(1, 'Olga', 'Outsider'),
							suggest(2, 'Paul', 'Hudson', {
								account: {
									id: 30,
									name: 'Paul Hudson',
									isReviewer: true,
									reviewRoundIds: [],
								},
							}),
							suggest(3, 'Aisla', 'McCrae', {
								approvedAt: '2024-02-15T09:00:00+00:00',
								account: {
									id: 31,
									name: 'Aisla McCrae',
									isReviewer: true,
									reviewRoundIds: [10],
								},
							}),
						],
					}),
				),
			],
		},
	},
};

/** By the authors: somebody new, a reviewer of the journal, and one who was asked */
export const Default = {};
