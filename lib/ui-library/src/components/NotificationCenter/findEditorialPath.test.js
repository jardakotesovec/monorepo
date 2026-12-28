import {describe, expect, test} from 'vitest';
import {findEditorialPath} from './findEditorialPath.js';

const router = {
	resolve: (path) => ({
		name: path.startsWith('/workflow') ? 'workflow' : 'notFound',
	}),
};
const find = (url) =>
	findEditorialPath(url, 'https://ojs.org/demo/en/', router);

describe('findEditorialPath', () => {
	test('a page of the open journal', () => {
		expect(find('https://ojs.org/demo/en/workflow/12?tab=1')).toBe(
			'/workflow/12?tab=1',
		);
	});

	test('everything else is opened by the browser', () => {
		expect(find('https://ojs.org/demo/en/article/view/3')).toBeNull();
		expect(find('https://ojs.org/second/en/workflow/12')).toBeNull();
		expect(find('https://ojs.org/demo/fr_CA/workflow/12')).toBeNull();
	});
});
