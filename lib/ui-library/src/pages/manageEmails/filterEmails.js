/** Nobody sends the email, the application does. */
export const SENT_BY_SYSTEM = 'system';

/**
 * The emails with the phrase in their name or description, which have one of the values of each filter
 *
 * @param {Array} emails
 * @param {Object} options
 * @param {string} options.searchPhrase
 * @param {Object} options.filters - `{groups: ['review'], sentBy: ['system'], sentTo: []}`
 */
export function filterEmails(emails, {searchPhrase, filters}) {
	const phrase = searchPhrase.trim().toLowerCase();

	return emails.filter(
		(email) =>
			[email.name, email.description].some((text) =>
				text.toLowerCase().includes(phrase),
			) &&
			Object.entries(filters).every(
				([param, values]) =>
					!values.length || values.some((value) => has(email, param, value)),
			),
	);
}

/** Is there an email that a choice of a filter would show? */
export const hasEmails = (emails, param, value) =>
	emails.some((email) => has(email, param, value));

function has(email, param, value) {
	return param === 'sentBy' && value === SENT_BY_SYSTEM
		? !email.sentBy.length
		: email[param].includes(value);
}
