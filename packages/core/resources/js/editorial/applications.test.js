import fs from 'node:fs';
import path from 'node:path';
import {beforeAll, describe, expect, test, vi} from 'vitest';

/**
 * What the three applications put into the common interface has to fit it: names of forms and pages.
 * A tab that the library does not have stops its page, see settingsTabs.js, and the journey opens them all.
 */

const root = path.resolve(import.meta.dirname, '../../../../..');
const PARTS = {
	ojs: () => load('../../../../../apps/ojs/resources/js/editorial'),
	omp: () => load('../../../../../apps/omp/resources/js/editorial'),
	ops: () => load('../../../../../apps/ops/resources/js/editorial'),
};
const applications = Object.keys(PARTS);

async function load(directory) {
	const [fields, menu, routes] = await Promise.all(
		['settingsFields', 'menu', 'routes'].map(
			(file) => import(/* @vite-ignore */ `${directory}/${file}.js`),
		),
	);
	return {
		settingsFields: fields.settingsFields,
		getMenuItems: menu.getMenuItems,
		routes: routes.routes,
	};
}

beforeAll(() => {
	vi.stubGlobal('pkp', {localeKeys: new Proxy({}, {get: (_, key) => key})});
});

function sourcesOf(directory) {
	return fs
		.readdirSync(directory, {recursive: true})
		.filter(
			(name) => /\.(js|vue)$/.test(name) && !/\.(test|stories)/.test(name),
		)
		.map((name) => fs.readFileSync(path.join(directory, name), 'utf8'))
		.join('\n');
}

const everybody = {
	user: {
		isSiteAdmin: true,
		context: {features: new Proxy({}, {get: () => true})},
		site: {url: 'https://mock'},
	},
	can: () => true,
	hasRole: () => true,
	views: {},
};

describe.each(applications)('%s', (application) => {
	test('adds fields only to forms that there are', async () => {
		const {settingsFields} = await PARTS[application]();
		const library = sourcesOf(path.join(root, 'lib/ui-library/src'));
		const unknown = Object.keys(settingsFields).filter(
			(id) =>
				!new RegExp(
					`(formTab\\(\\s*|\\bid: |\\bid=|initEmptyForm\\()["']${id}["']`,
				).test(library),
		);

		expect(unknown).toEqual([]);
	});

	test('has a page for each entry of its menu, and each name once', async () => {
		const {getMenuItems, routes} = await PARTS[application]();
		const names = routes.map(({name}) => name).filter(Boolean);
		const entries = getMenuItems(everybody).flatMap(
			(item) => item.items ?? item,
		);

		expect(new Set(names).size).toBe(names.length);
		const targets = entries
			.filter(({route}) => route)
			.map(({route}) => route.name ?? route);
		expect(targets).toEqual(
			expect.arrayContaining(['settings.workflow', 'tools', 'comments']),
		);
		expect(targets.filter((name) => !names.includes(name))).toEqual([]);
	});
});
