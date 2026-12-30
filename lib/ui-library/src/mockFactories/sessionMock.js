/** The signed-in user, as `GET me` answers it */
export const sessionMock = {
	id: 20,
	name: 'Daniel Barnes',
	username: 'dbarnes',
	initials: 'DB',
	roles: ['manager'],
	permissions: [],
	impersonator: null,
	context: {
		id: 1,
		path: 'publicknowledge',
		name: 'Journal of Public Knowledge',
		url: 'https://mock/index.php/publicknowledge',
		privacyUrl: 'https://mock/index.php/publicknowledge/about/privacy',
		primaryLocale: 'en',
		locales: [
			{code: 'en', name: 'English'},
			{code: 'fr_CA', name: 'français'},
		],
		formLocales: [
			{code: 'en', name: 'English'},
			{code: 'fr_CA', name: 'français'},
		],
		features: {submissions: true, issues: true, galleys: true},
	},
	contexts: [],
	site: {
		name: 'Open Journal Systems',
		minPasswordLength: 8,
		url: 'https://mock/index.php',
		primaryLocale: 'en',
		locales: [
			{code: 'en', name: 'English'},
			{code: 'fr_CA', name: 'français'},
		],
		formLocales: [
			{code: 'en', name: 'English'},
			{code: 'fr_CA', name: 'français'},
		],
	},
};
