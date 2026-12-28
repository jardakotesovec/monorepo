import {localize} from '@/utils/i18n';

/**
 * From where a file can be attached, and how the API calls a list of their ids.
 * One that is `present` is part of the message already.
 */
const idNames = {
	upload: 'uploadIds',
	submissionFile: 'submissionFileIds',
	libraryFile: 'libraryFileIds',
};

/**
 * A file that is attached to a message
 *
 * @param {string} source - `upload`, `submissionFile`, `libraryFile` or `present`
 * @param {Object} file - As the API gives it
 */
export function toAttachment(source, {id, name, mimeType, url}) {
	return {
		key: `${source}-${id}`,
		source,
		id,
		name: localize(name),
		mimeType,
		url: url ?? null,
	};
}

/**
 * What the API takes with a message
 *
 * @param {Array} attachments - See toAttachment()
 * @return {Object} `{uploadIds, submissionFileIds, libraryFileIds}`, only those that are needed
 */
export function toAttachmentIds(attachments) {
	const ids = {};

	attachments
		.filter(({source}) => source in idNames)
		.forEach(({source, id}) => {
			(ids[idNames[source]] ??= []).push(id);
		});

	return ids;
}
