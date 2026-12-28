/**
 * What is wrong with a draft, `{property, locale, message}` with `locale` null
 * for what is not said in several languages.
 */

export function withoutProperties(problems, properties) {
	return problems.filter(({property}) => !properties.includes(property));
}

/** Those for the fields of a form, as its `errors` */
export function toFieldErrors(problems, fields) {
	const errors = {};

	fields.forEach(({name, isMultilingual}) => {
		const ofField = problems.filter(({property}) => property === name);
		if (!ofField.length) {
			return;
		}
		if (!isMultilingual) {
			errors[name] = ofField.map(({message}) => message);
			return;
		}
		errors[name] = {};
		ofField.forEach(({locale, message}) => {
			(errors[name][locale] ??= []).push(message);
		});
	});

	return errors;
}

/** The values that are not as they were, by name */
export function getChanges(before, after) {
	return Object.fromEntries(
		Object.entries(after).filter(
			([name, value]) => JSON.stringify(value) !== JSON.stringify(before[name]),
		),
	);
}
