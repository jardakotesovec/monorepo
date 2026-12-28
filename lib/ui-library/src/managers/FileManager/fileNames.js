/** What people add to the name of a file for its next version: "Article (2)", "Article_v3", "Article revised" */
const versionMark = /[\s._-]*(\(\d+\)|v\d+|(rev(ised|ision)?|final|copy)\d*)$/;

function withoutVersion(name) {
	let base = name.toLowerCase().replace(/\.[a-z0-9]+$/, '');
	while (versionMark.test(base)) {
		base = base.replace(versionMark, '');
	}
	return base;
}

/**
 * Is it probably a new version of the other file?
 *
 * @param {string} name
 * @param {string} otherName
 */
export function isSimilarName(name, otherName) {
	const base = withoutVersion(name);
	return base !== '' && base === withoutVersion(otherName);
}

/**
 * The file of which another one is probably a new version. The same name is
 * more than a similar one, which can be e.g. the PDF of a web page.
 *
 * @param {string} name
 * @param {Array} files
 * @param {Function} getName - Of one of the files
 */
export function findSimilar(name, files, getName) {
	return (
		files.find((file) => getName(file).toLowerCase() === name.toLowerCase()) ??
		files.find((file) => isSimilarName(name, getName(file)))
	);
}
