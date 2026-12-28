/**
 * The form has the switches of a section in one list of what is ticked. One of
 * them is the other way round there: "Will not be peer-reviewed".
 */
const SAME = [
	'isInactive',
	'abstractsNotRequired',
	'isEditorRestricted',
	'hideTitle',
	'hideAuthor',
];
const OPPOSITE = {isNotReviewed: 'isPeerReviewed'};

/** The options that are ticked for a section */
export function toOptions(section) {
	return [
		...SAME.filter((name) => section[name]),
		...Object.keys(OPPOSITE).filter((name) => !section[OPPOSITE[name]]),
	];
}

/** The values of the form with the properties of a section in place of `options` */
export function fromOptions({options, ...values}) {
	return {
		...values,
		...Object.fromEntries(SAME.map((name) => [name, options.includes(name)])),
		...Object.fromEntries(
			Object.entries(OPPOSITE).map(([name, property]) => [
				property,
				!options.includes(name),
			]),
		),
	};
}
