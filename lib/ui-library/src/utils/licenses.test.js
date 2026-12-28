import {describe, expect, test, vi} from 'vitest';
import {getLicenseName} from './licenses';

vi.mock('@/utils/i18n', () => ({t: (key) => key}));

describe('getLicenseName', () => {
	test.each([
		[
			'https://creativecommons.org/licenses/by/4.0',
			'submission.license.cc.by4',
		],
		[
			'http://creativecommons.org/licenses/by-nc/4.0/',
			'submission.license.cc.by-nc4',
		],
		['https://creativecommons.org/licenses/by/3.0/', 'CC BY 3.0'],
		['https://example.org/license', 'https://example.org/license'],
	])('of %s is %s', (url, name) => expect(getLicenseName(url)).toBe(name));
});
