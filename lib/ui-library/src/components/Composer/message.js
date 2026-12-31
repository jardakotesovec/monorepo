import {getLetterLocales, getLetterText, splitAddresses} from '@/utils/letter';
import {stripHtml} from '@/utils/html';
import {toAttachmentIds} from '@/components/FileAttacher/attachments.js';

/**
 * An email that somebody writes with the Composer, with the usual text to start with
 *
 * @param {Object} letter - From the API, see utils/letter.js
 * @param {Array} recipientIds
 * @param {Array} [preferredLocales] - The first in which there is a text is taken
 */
export function createMessage(letter, recipientIds, preferredLocales = []) {
	const [locale = preferredLocales[0]] = getLetterLocales(
		letter,
		preferredLocales,
	);

	return {
		locale,
		recipientIds,
		cc: '',
		bcc: '',
		...getLetterText(letter, letter.templates[0]?.key, locale),
		attachments: [],
	};
}

/** What the API takes for an email */
export function toLetterRequest({
	locale,
	recipientIds,
	cc,
	bcc,
	subject,
	body,
	attachments,
}) {
	const copies = {cc: splitAddresses(cc), bcc: splitAddresses(bcc)};

	return {
		locale,
		recipientIds,
		subject,
		body,
		...(copies.cc.length && {cc: copies.cc}),
		...(copies.bcc.length && {bcc: copies.bcc}),
		...toAttachmentIds(attachments),
	};
}

/** The beginning of a text, for a list of templates */
export function getSnippet(html, length = 70) {
	// Paragraphs follow each other without a space.
	const text = stripHtml(html.replace(/<(?=\/?(p|div|li|br|h\d)\b)/g, ' <'))
		.replace(/\s+/g, ' ')
		.trim();

	return text.length <= length ? text : `${text.slice(0, length).trim()}...`;
}
