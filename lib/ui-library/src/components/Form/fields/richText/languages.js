const files = import.meta.glob('./langs/*.js');
const available = Object.keys(files).map((file) => file.slice(8, -3));

/**
 * The translation of TinyMCE for a language of the interface
 *
 * `fr_CA` has none of its own and gets `fr_FR`; without any it is English.
 */
export function findEditorLanguage(locale, codes = available) {
	const [language] = locale.split(/[_@]/);

	return (
		codes.find((code) => code === locale) ??
		codes.find((code) => code === language) ??
		codes.find((code) => code.startsWith(`${language}_`))
	);
}

/** Has to be done before the first editor opens. */
export async function loadEditorLanguage(locale) {
	const language = findEditorLanguage(locale);

	if (language) {
		await import('tinymce/tinymce'); // the files add themselves to it
		await files[`./langs/${language}.js`]();
	}
}
