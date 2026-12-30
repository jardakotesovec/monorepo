/** An entry of `GET submissions/{id}/reviewRounds` */
export function getReviewRoundMock({reviews, can, ...overrides} = {}) {
	return {
		id: 10,
		stage: 'review',
		round: 1,
		label: `Review (Round ${overrides.round ?? 1})`,
		publicationId: 20,
		isCurrent: true,
		status: 'pendingReviewers',
		statusText: 'Waiting for reviewers to be assigned.',
		wereRevisionsRequested: false,
		reviews: {active: 0, submitted: 0, confirmed: 0, required: 0, ...reviews},
		authorResponse: {
			authors: [],
			requestedAt: null,
			submittedAt: null,
			submittedBy: null,
			isConfirmed: false,
		},
		can: {
			assignReviewer: true,
			createReviewer: true,
			manageAuthorResponse: true,
			requestAuthorResponse: false,
			submitAuthorResponse: false,
			...can,
		},
		...overrides,
	};
}
