/**
 * Loads what a CSL citation style needs: the citation processor
 * (citeproc-js), the style's CSL file and the CSL locale files with the
 * terms of a language. The styles and locales are kept in ./csl. Each of them
 * is a separate file of the build that the browser fetches when it is used.
 */
const styles = import.meta.glob('./csl/styles/*.csl', {
	query: '?raw',
	import: 'default',
});
const locales = import.meta.glob('./csl/locales/*.xml', {
	query: '?raw',
	import: 'default',
});

/** @returns {Promise<object>} citeproc-js, known as `CSL`. */
export async function loadCiteProc() {
	return (await import('citeproc')).default;
}

/** @returns {Promise<string>} The style as XML. */
export function loadCslStyle(styleId) {
	return styles[`./csl/styles/${styleId}.csl`]();
}

/**
 * The list of CSL locales there are: the locales.json of the CSL locale
 * repository.
 *
 * @returns {Promise<object>}
 */
export async function loadCslLocaleIndex() {
	return (await import('./csl/locales/locales.json')).default;
}

/**
 * Load CSL locales, e.g. `['en-US', 'fr-FR', 'fr-CA']`.
 *
 * @returns {Promise<Map<string, string>>} Each locale as XML, by name.
 */
export async function loadCslLocales(names) {
	return new Map(
		await Promise.all(
			names.map(async (name) => [
				name,
				await locales[`./csl/locales/locales-${name}.xml`](),
			]),
		),
	);
}
