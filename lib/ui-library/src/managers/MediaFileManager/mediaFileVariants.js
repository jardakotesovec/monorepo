/** A picture can be there twice: for the page and for print. */
export function isWebVersion({genre, variantType}) {
	return !!genre?.supportsFileVariants && variantType === 'web';
}

export function isHighResolutionVersion({variantType}) {
	return variantType === 'highResolution';
}

/**
 * The files of a version, the newest first, with those that belong together one
 * after the other, the one for the web first
 */
export function groupFiles(files) {
	const groups = new Map();
	files.forEach((file) => {
		const key = file.variantGroupId
			? `group-${file.variantGroupId}`
			: `file-${file.id}`;
		groups.set(key, [...(groups.get(key) ?? []), file]);
	});

	const getNewestId = ({files}) => Math.max(...files.map(({id}) => id));
	return [...groups]
		.map(([key, members]) => ({
			key,
			files: members.sort(
				(a, b) =>
					Number(isHighResolutionVersion(a)) -
						Number(isHighResolutionVersion(b)) || a.id - b.id,
			),
		}))
		.sort((a, b) => getNewestId(b) - getNewestId(a));
}

/** The file that is linked with this one, or undefined */
export function getCounterpart(file, files) {
	return file.variantGroupId
		? files.find(
				({id, variantGroupId}) =>
					id !== file.id && variantGroupId === file.variantGroupId,
			)
		: undefined;
}

/** What can be linked with a file: those of the same type in the other resolution */
export function getCandidates(file, files) {
	const isOther = isWebVersion(file) ? isHighResolutionVersion : isWebVersion;
	return files.filter(
		(other) => isOther(other) && other.genreId === file.genreId,
	);
}

/** `{idOfWebVersion: idOfHighResolutionVersion}`, with '' for those without one */
export function getLinks(files) {
	return Object.fromEntries(
		files
			.filter(isWebVersion)
			.map((file) => [file.id, getCounterpart(file, files)?.id ?? '']),
	);
}

/**
 * The requests that lead from the present links to the chosen ones. What is no
 * longer linked comes first, so that a file is free for its new counterpart.
 */
export function getLinkChanges(links, presentLinks) {
	return Object.entries(presentLinks)
		.map(([id, present]) => ({
			id: Number(id),
			variantFileId: Number(links[id]) || null,
			present: Number(present) || null,
		}))
		.filter(({variantFileId, present}) => variantFileId !== present)
		.sort((a, b) => Number(!!a.variantFileId) - Number(!!b.variantFileId))
		.map(({id, variantFileId}) => ({id, variantFileId}));
}
