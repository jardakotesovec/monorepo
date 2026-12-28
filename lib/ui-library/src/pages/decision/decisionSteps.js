import {
	createMessage,
	getMissingFields,
	toLetterRequest,
} from '@/components/Composer/message.js';

/** The names of the letters in the API are the ids of their steps, too. */
export const letterIds = ['authors', 'reviewers', 'editors'];

/**
 * What the editor can add to a decision, before anything was changed
 *
 * @param {Object} decision - From GET possibleDecisions/{type}
 * @param {Array} [preferredLocales] - In which language the letters begin
 */
export function createInput({letters, files}, preferredLocales = []) {
	return {
		requestFee: true,
		messages: Object.fromEntries(
			letterIds
				.filter((id) => letters[id])
				.map((id) => [
					id,
					createMessage(
						letters[id],
						letters[id].recipients.map((recipient) => recipient.id),
						preferredLocales,
					),
				]),
		),
		skippedIds: [],
		fileIds: (files?.lists ?? [])
			.filter(({isSelected}) => isSelected)
			.flatMap(({files}) => files.map(({id}) => id)),
	};
}

/** What POST decisions takes. Letters that were skipped are left out. */
export function toDecisionRequest(
	{type, reviewRoundId, fee, files},
	{requestFee, messages, skippedIds, fileIds},
) {
	const letters = Object.entries(messages).filter(
		([id]) => !skippedIds.includes(id),
	);

	return {
		decision: type,
		...(reviewRoundId && {reviewRoundId}),
		...(fee && {requestFee}),
		...(letters.length && {
			letters: Object.fromEntries(
				letters.map(([id, message]) => [id, toLetterRequest(message)]),
			),
		}),
		...(files && {fileIds}),
	};
}

/**
 * What of the letters is still missing
 *
 * @return {Object} `{authors: ['subject', 'body']}`
 */
export function getMissing({messages, skippedIds}) {
	return Object.fromEntries(
		Object.entries(messages)
			.filter(([id]) => !skippedIds.includes(id))
			.map(([id, message]) => [id, getMissingFields(message)])
			.filter(([, fields]) => fields.length),
	);
}

/**
 * The errors of the API by the step and the field they belong to:
 * `letters.authors.cc.0` is about the field `cc` of the step `authors`.
 *
 * @return {Object} `{authors: {cc: ['…']}, files: {fileIds: ['…']}, '': {decision: ['…']}}`
 */
export function groupErrors(errors) {
	const attachments = ['uploadIds', 'submissionFileIds', 'libraryFileIds'];
	const steps = {fileIds: 'files', requestFee: 'fee'};
	const groups = {};

	for (const [key, texts] of Object.entries(errors ?? {})) {
		const parts = key.split('.');
		const isLetter = parts[0] === 'letters' && letterIds.includes(parts[1]);
		const step = isLetter ? parts[1] : (steps[parts[0]] ?? '');
		const name = (isLetter ? parts[2] : parts[0]) ?? 'body';
		const field = attachments.includes(name) ? 'attachments' : name;

		groups[step] ??= {};
		groups[step][field] = [
			...new Set([...(groups[step][field] ?? []), ...texts]),
		];
	}
	return groups;
}

/** Where the page came from, if that is a page of this application */
export function getReturnPath(ret) {
	return typeof ret === 'string' && /^\/(?![/\\])/.test(ret) ? ret : null;
}
