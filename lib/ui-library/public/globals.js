/** What packages/core/resources/js/editorial/runtime.js sets in the application */
window.pkp = {
	site: {baseUrl: '', contextsApiUrl: 'https://mock/api/v2/contexts'},

	currentUser: {csrfToken: '1234'},

	/** The context of the page */
	context: {
		apiBaseUrl: 'https://mock/api/v2/journals/publicknowledge/',
		pageBaseUrl: 'https://mock/publicknowledge/en/',
		currentLocale: 'en',
		primaryLocale: 'en',
		supportedFormLocales: {
			en: 'English',
			fr_CA: 'français',
		},
		timeZone: 'UTC',
		dateFormatShort: 'm/d/Y',
		dateFormatLong: 'F j, Y',
		datetimeFormatShort: 'm/d/Y h:i A',
		datetimeFormatLong: 'F j, Y - h:i A',
		timeFormat: 'h:i A',
	},
};
