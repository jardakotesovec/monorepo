/**
 * Fills `window.pkp`, from which the component library and plugins read where
 * they run: addresses, languages, date formats and messages.
 */
export function setUpRuntime({config, me, messages, helpUrl}) {
	const owner = me.context ?? me.site;

	window.pkp = {
		...window.pkp,
		localeKeys: messages,
		site: {
			baseUrl: config.siteUrl,
			contextsApiUrl: config.contextsApiUrl,
			/** See getStages() */
			stages: me.site.stages,
		},
		context: {
			helpUrl,
			/** Null in the administration, which belongs to the site */
			id: me.context?.id ?? null,
			apiBaseUrl: `${config.apiUrl}/`,
			pageBaseUrl: `${config.baseUrl}/`,
			/** Goes before a language and the page */
			languageUrl: config.languageUrl,
			logoutUrl: config.logoutUrl,
			currentLocale: config.locale,
			...contextOf(owner),
		},
		// Who that is, is in the session store.
		currentUser: {csrfToken: config.csrfToken},
	};
}

/** The settings of the context or the site may change while somebody works with it. */
export function updateRuntime(owner) {
	Object.assign(window.pkp.context, contextOf(owner));
}

function contextOf(owner) {
	const names = (languages) =>
		Object.fromEntries(languages.map(({code, name}) => [code, name]));

	return {
		primaryLocale: owner.primaryLocale,
		supportedFormLocales: names(owner.formLocales),
		timeZone: owner.timeZone,
		dateFormatShort: owner.dateFormatShort,
		dateFormatLong: owner.dateFormatLong,
		timeFormat: owner.timeFormat,
		datetimeFormatShort: owner.datetimeFormatShort,
		datetimeFormatLong: owner.datetimeFormatLong,
		// The site has none.
		usualDateFormats: owner.usualDateFormats,
	};
}
