import {describe, expect, test} from 'vitest';
import {nextSort, parseSort, readIds, upgradeQuery} from './dashboardAddress';

describe('upgradeQuery', () => {
	test.each([
		['assigned-to-me', 'assigned'],
		['needs-editor', 'needsEditor'],
		['initial-review', 'submission'],
		['revisions-submitted', 'revisionsSubmitted'],
		['reviewer-assignments-completed', 'completed'],
		['published', 'published'],
	])('the view %s is now %s', (old, view) => {
		expect(upgradeQuery({currentViewId: old})).toEqual({view});
	});

	test('search, sorting and filters have new names', () => {
		expect(
			upgradeQuery({
				currentViewId: 'active',
				searchPhrase: 'kelp',
				sortColumn: 'lastActivityAt',
				sortDirection: 'ascending',
				assignedTo: ['4', '5'],
				assignedTo_label: ['A', 'B'],
				sectionIds: '1',
			}),
		).toEqual({
			view: 'active',
			search: 'kelp',
			sort: 'lastActivityAt',
			editorIds: ['4', '5'],
			sectionIds: '1',
		});
		expect(upgradeQuery({sortColumn: 'id'})).toEqual({sort: '-id'});
	});

	test('the workflow opens where it did', () => {
		const query = {workflowSubmissionId: '7', workflowMenuKey: 'workflow_3_12'};
		expect(upgradeQuery(query)).toEqual({
			workflowSubmissionId: '7',
			workflowMenuKey: 'workflow_review_12',
		});
		expect(upgradeQuery({workflowMenuKey: 'workflow_1'})).toEqual({
			workflowMenuKey: 'workflow_submission',
		});
		expect(upgradeQuery({workflowMenuKey: 'workflow_2_12'})).toEqual({
			workflowMenuKey: 'workflow_internalReview_12',
		});
		expect(
			upgradeQuery({workflowMenuKey: 'publication_12_titleAbstract'}),
		).toBeNull();
	});

	test('present names stay', () => {
		expect(upgradeQuery({view: 'active', sort: '-id'})).toBeNull();
		expect(upgradeQuery({})).toBeNull();
	});
});

test('sorting goes from descending to ascending to none', () => {
	expect(nextSort(undefined, 'id')).toBe('-id');
	expect(nextSort('-id', 'id')).toBe('id');
	expect(nextSort('id', 'id')).toBeUndefined();
	expect(nextSort('id', 'lastActivityAt')).toBe('-lastActivityAt');
	expect(parseSort('-id')).toEqual({column: 'id', direction: 'descending'});
	expect(parseSort('id')).toEqual({column: 'id', direction: 'ascending'});
	expect(parseSort(undefined).direction).toBe('none');
});

test('readIds', () => {
	expect(readIds('4')).toEqual([4]);
	expect(readIds(['4', 'x', '5'])).toEqual([4, 5]);
	expect(readIds(undefined)).toEqual([]);
});
