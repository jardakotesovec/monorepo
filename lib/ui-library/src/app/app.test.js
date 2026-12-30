import {expect, test} from 'vitest';
import {app, defineApp} from './app.js';

test('an application says what it has instead', () => {
	const {submissionFilters} = app;
	defineApp({publicationTabs: ['titleAbstract']});

	expect(app.publicationTabs).toEqual(['titleAbstract']);
	expect(app.submissionFilters).toBe(submissionFilters);
	expect(() => defineApp({publicationTab: []})).toThrow('publicationTab');
});
