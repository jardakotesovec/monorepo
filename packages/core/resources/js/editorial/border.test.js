import fs from 'node:fs';
import path from 'node:path';
import {expect, test} from 'vitest';
import counted from './border.json';

/*
 * The words of journals in what a press and a preprint server show, by file. No number may
 * grow. What only a journal has belongs into its definition.js or extend.js.
 *
 * Many of them stay: comments, names in old addresses, a galley of a preprint.
 * After you took some away: WRITE_BORDER=1 npx vitest run border
 */
const WORDS = /issue|galley|journal|article|subscription/gi;
const IMPORTS = /(?:from|import)\s*\(?\s*['"]([^'"]+)['"]/g;

const root = path.resolve(import.meta.dirname, '../../../../..');
const library = path.join(root, 'lib/ui-library/src');
const core = path.join(root, 'packages/core/resources/js');

/** The scripts that a file imports, also those that are loaded later. What npm has does not count. */
function importsOf(file) {
	return [...fs.readFileSync(file, 'utf8').matchAll(IMPORTS)]
		.map(([, name]) =>
			name.startsWith('.')
				? path.resolve(path.dirname(file), name)
				: name.replace(/^@\//, `${library}/`).replace(/^~core\//, `${core}/`),
		)
		.filter((name) => path.isAbsolute(name))
		.flatMap((name) => [name, `${name}.js`, `${name}.vue`, `${name}/index.js`])
		.filter((name) => /\.(js|vue)$/.test(name) && fs.existsSync(name));
}

function filesFrom(start) {
	const files = new Set([start]);
	// A set goes on with what is added on the way.
	files.forEach((file) => importsOf(file).forEach((name) => files.add(name)));
	return files;
}

test('the words of journals in the common interface only become fewer', () => {
	const files = ['omp', 'ops'].flatMap((application) => [
		...filesFrom(
			path.join(root, `apps/${application}/resources/js/editorial/main.js`),
		),
	]);
	const counts = Object.fromEntries(
		[...new Set(files)]
			.filter((file) => file.startsWith(library) || file.startsWith(core))
			.map((file) => [
				path.relative(root, file),
				(fs.readFileSync(file, 'utf8').match(WORDS) ?? []).length,
			])
			.filter(([, count]) => count > 0)
			.sort(([a], [b]) => (a < b ? -1 : 1)),
	);

	expect(files.length).toBeGreaterThan(500);
	if (process.env.WRITE_BORDER) {
		fs.writeFileSync(
			path.join(import.meta.dirname, 'border.json'),
			`${JSON.stringify(counts, null, '\t')}\n`,
		);
		return;
	}
	expect(counts).toEqual(counted);
});
