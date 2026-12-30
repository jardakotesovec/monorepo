const sections = [
	{
		id: 1,
		title: {en: 'Articles'},
		policy: {en: '<p>Original research of any length.</p>'},
	},
	{id: 2, title: {en: 'Reviews'}, policy: {}},
];

/** What `GET submissionOptions` answers to an author */
export function getSubmissionOptionsMock(overrides = {}) {
	return {
		canStart: true,
		obstacle: null,
		introduction: {
			en: '<p>Thank you for submitting to the Journal of Public Knowledge.</p>',
		},
		submissionChecklist: {
			en: '<p>All submissions must meet the following requirements.</p><ul><li>All references have been checked.</li></ul>',
		},
		asksForPrivacyConsent: true,
		defaultLocale: 'en',
		locales: ['en', 'fr_CA'],
		isSectionRequired: true,
		sections,
		userGroups: [{id: 14, name: {en: 'Author'}, role: 'author'}],
		...overrides,
	};
}

/** What `GET submissions/{id}/wizard` answers about a draft */
export function getWizardMock(overrides = {}) {
	return {
		submissionId: 19,
		publicationId: 20,
		savedLinkTo: ['author@example.org'],
		confirmationTo: ['author@example.org'],
		step: 'files',
		steps: [
			['files', 'Upload Files', 'Provide any files our editors may need.'],
			['details', 'Details', 'Please provide the following details.'],
			['contributors', 'Contributors', 'Add all of the contributors.'],
			['editors', 'For the Editors', 'Help our editors with your submission.'],
			['reviewerSuggestions', 'Reviewer Suggestions', 'Who could review it?'],
			['review', 'Review', 'Review what you have entered.'],
		].map(([step, label, help]) => ({
			step,
			label,
			help: {en: `<p>${help}</p>`},
		})),
		problems: [],
		canSubmit: true,
		copyrightNotice: null,
		locales: ['en', 'fr_CA'],
		isSectionRequired: true,
		sections,
		categories: null,
		...overrides,
	};
}
