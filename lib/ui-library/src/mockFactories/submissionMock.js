const publication = {
	id: 20,
	status: 'queued',
	versionStage: 'AO',
	versionMajor: 1,
	versionMinor: 0,
	versionName: "Author's Original 1.0",
	publicationDate: null,
	url: null,
	previewUrl:
		'https://mock/index.php/publicknowledge/en/article/view/19/version/20',
};

const common = {
	id: 19,
	locale: 'en',
	stage: 'submission',
	status: 'queued',
	isDraft: false,
	submittedAt: '2024-02-10T11:01:02+00:00',
	lastActivityAt: '2024-02-17T11:01:48+00:00',
	title: 'Finocchiaro: Arguments About Arguments',
	authorsShort: 'Woods',
	section: {id: 2, title: {en: 'Articles'}},
	currentPublication: publication,
	reviewRound: null,
	notices: [],
};

/** A submission as `GET submissions/{id}` answers it to an editor. */
export function getSubmissionMock({stages = [], can, ...overrides} = {}) {
	return {
		...common,
		languageName: 'English',
		wizardStep: null,
		commentsForTheEditors: null,
		publications: [publication],
		stages: [
			{stage: 'submission', label: 'Submission'},
			{stage: 'review', label: 'Review'},
			{stage: 'copyediting', label: 'Copyediting'},
			{stage: 'production', label: 'Production'},
		].map((stage) => ({
			...stage,
			hasRounds: stage.stage === 'review' && !!overrides.reviewRound,
			can: {view: true, viewWorkflow: true},
			...stages.find((override) => override.stage === stage.stage),
		})),
		can: {
			update: true,
			delete: true,
			changeLanguage: true,
			updateFunders: true,
			createVersion: true,
			sendToEditor: true,
			viewWorkflow: true,
			follow: false,
			viewActivityLog: true,
			viewAuthors: true,
			viewDetails: true,
			managePublicationFee: false,
			submit: false,
			attachFiles: true,
			...can,
		},
		...overrides,
	};
}

/** An entry of `GET submissions`, the list of the editors. */
export function getSubmissionListItemMock({can, reviews, ...overrides} = {}) {
	return {
		...common,
		daysInStage: 3,
		daysInactive: 3,
		editors: [{id: 20, name: 'Daniel Barnes', recommendOnly: false}],
		reviews: {
			active: 0,
			submitted: 0,
			confirmed: 0,
			required: 0,
			assignments: [],
			...reviews,
		},
		can: {
			view: true,
			update: true,
			delete: true,
			viewWorkflow: true,
			...can,
		},
		...overrides,
	};
}
