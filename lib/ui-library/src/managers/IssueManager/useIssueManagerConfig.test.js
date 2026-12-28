import {beforeAll, expect, test, vi} from 'vitest';
import {useIssueManagerConfig} from './useIssueManagerConfig.js';

beforeAll(() => {
	vi.stubGlobal('pkp', {
		localeKeys: {},
		context: {
			currentLocale: 'en',
			timeZone: 'UTC',
			dateFormatShort: 'Y-m-d',
		},
	});
});

test('the day of publication is shown for published issues', () => {
	const {getColumns} = useIssueManagerConfig();

	expect(getColumns({isPublished: false})).toHaveLength(2);
	const day = getColumns({isPublished: true})[1];
	expect(day.props.getText({publicationDate: '2026-02-03'})).toContain('2026');
	expect(day.props.getText({publicationDate: null})).toBe('');
});
