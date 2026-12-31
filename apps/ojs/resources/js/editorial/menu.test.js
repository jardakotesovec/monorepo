import {beforeAll, beforeEach, describe, expect, test, vi} from 'vitest';
import {createPinia, setActivePinia} from 'pinia';
import {createMemoryHistory, createRouter} from 'vue-router';
import {useSessionStore} from '@/stores/sessionStore';
import {isPageFor} from '~core/editorial/access.js';
import {
	dashboardRoutes,
	getStartRoute,
} from '~core/editorial/dashboardRoutes.js';
import {
	findActiveKey,
	findGroup,
	getSubmissionLists,
} from '~core/editorial/menu.js';
import {workRoutes} from '~core/editorial/routes.js';
import {getMenuItems} from './menu.js';

beforeAll(() => {
	vi.stubGlobal('pkp', {
		localeKeys: new Proxy({}, {get: (_, key) => key}),
	});
});

function keysFor({
	permissions = [],
	roles = [],
	features = {},
	isSiteAdmin = false,
	views = {mySubmissions: [{view: 'active', label: 'Active', count: 2}]},
}) {
	const items = getMenuItems({
		user: {isSiteAdmin, context: {features}, site: {url: 'https://mock'}},
		can: (permission) => permissions.includes(permission),
		hasRole: (role) => roles.includes(role),
		views,
	});

	return items.flatMap((item) => item.items?.map(({key}) => key) ?? item.key);
}

describe('isPageFor', () => {
	test('of several permissions one is enough', () => {
		const isForWhoMay = (...permissions) =>
			isPageFor(
				{can: (permission) => permissions.includes(permission)},
				{permission: ['viewStatistics', 'manageSubscriptions']},
			);

		expect(isForWhoMay('manageSubscriptions')).toBe(true);
		expect(isForWhoMay('manageIssues')).toBe(false);
		expect(isForWhoMay()).toBe(false);
	});
});

describe('getMenuItems', () => {
	test('an author sees their submissions and can start a new one', () => {
		expect(keysFor({roles: ['author'], features: {submissions: true}})).toEqual(
			['dashboard.mySubmissions.active', 'submission'],
		);
	});

	test('a journal that takes no submissions offers none', () => {
		expect(
			keysFor({roles: ['author'], features: {submissions: false}}),
		).toEqual(['dashboard.mySubmissions.active']);
	});

	test('a permission alone does not show what the journal does not use', () => {
		const permissions = ['manageAnnouncements', 'manageDois', 'manageIssues'];

		expect(keysFor({permissions})).toEqual(['issues']);
		expect(
			keysFor({permissions, features: {announcements: true, dois: true}}),
		).toEqual(['announcements', 'dois', 'issues']);
	});

	test('groups without entries are left out', () => {
		expect(keysFor({})).toEqual([]);
	});

	test('only a site administrator sees the administration', () => {
		expect(keysFor({isSiteAdmin: true})).toEqual(['admin']);
		expect(keysFor({roles: ['manager']})).not.toContain('admin');
	});

	test('who looks after the subscriptions gets what belongs to them', () => {
		expect(
			keysFor({
				permissions: ['manageSubscriptions', 'manageInstitutions'],
				features: {payments: true, institutions: true},
			}),
		).toEqual(['institutions', 'payments', 'statistics.reports']);
		expect(keysFor({permissions: ['viewStatistics']})).toEqual(
			expect.arrayContaining(['statistics.publications', 'statistics.reports']),
		);
	});

	test('the COUNTER reports have a permission of their own', () => {
		expect(keysFor({permissions: ['viewStatistics']})).not.toContain(
			'statistics.counter',
		);
		expect(
			keysFor({permissions: ['viewStatistics', 'viewCounterReports']}),
		).toContain('statistics.counter');
	});

	test('managing users is separate from the other settings', () => {
		expect(keysFor({permissions: ['manageUsers']})).toEqual([
			'settings.access',
		]);
	});
});

describe('the lists of submissions', () => {
	const user = {
		context: {features: {submissions: true}},
		site: {url: 'https://mock'},
	};
	const editor = {can: () => true, hasRole: () => false};
	const views = {
		editorial: [
			{view: 'assigned', label: 'Assigned to me', count: 3},
			{view: 'reviewsOverdue', label: 'Reviews overdue', count: 1},
		],
	};
	const items = getMenuItems.bind(null, {user, ...editor, views});
	const list = () => items().find(({key}) => key === 'dashboard.editorial');

	test('have an entry for each view, and the search on top', () => {
		expect(list().items.map(({key}) => key)).toEqual([
			'dashboard.editorial.search',
			'dashboard.editorial.assigned',
			'dashboard.editorial.reviewsOverdue',
		]);
		expect(list().items.map(({badge}) => badge?.colorVariant)).toEqual([
			undefined,
			undefined,
			'attention-bg',
		]);
	});

	test('are in the menu before their views are known', () => {
		const [first] = getMenuItems({
			user,
			can: () => false,
			hasRole: (role) => role === 'reviewer',
		});

		expect(first).toMatchObject({
			key: 'dashboard.reviewAssignments',
			items: [],
		});
	});

	test.each([
		[{name: 'dashboard.editorial', query: {}}, 'dashboard.editorial.assigned'],
		[
			{name: 'dashboard.editorial', query: {view: 'reviewsOverdue'}},
			'dashboard.editorial.reviewsOverdue',
		],
		[
			{name: 'dashboard.editorial', query: {view: 'search'}},
			'dashboard.editorial.search',
		],
		[{name: 'settings.workflow.emails', query: {}}, 'settings.workflow'],
		[{name: 'submission', query: {id: '5'}}, 'submission'],
		[{name: 'profile', query: {}}, null],
	])('%o is marked in the menu', (route, key) => {
		expect(findActiveKey(items(), route)).toBe(key);
	});

	test('are only for those who have such a list', () => {
		const lists = dashboardRoutes.filter(({name}) => name);
		const reader = {can: () => false, hasRole: () => false};
		expect(lists).toHaveLength(3);
		expect(lists.some(({meta}) => isPageFor(reader, meta.requires))).toBe(
			false,
		);
	});

	test('there is none of reviews where nothing is reviewed', () => {
		pkp.site = {stages: [{stage: 'production', isReview: false}]};
		const reviewer = {
			can: () => false,
			hasRole: (role) => role === 'reviewer',
			context: user.context,
		};
		const {meta} = dashboardRoutes.find(
			({name}) => name === 'dashboard.reviewAssignments',
		);

		expect(getSubmissionLists(reviewer)).toEqual([]);
		expect(getStartRoute(reviewer)).toBeNull();
		expect(isPageFor(reviewer, meta.requires)).toBe(false);
		delete pkp.site;
		expect(isPageFor(reviewer, meta.requires)).toBe(true);
	});

	test('begin with the one in which there is work', () => {
		const routeFor = (roles, query) =>
			getStartRoute(
				{
					can: () => roles.includes('manager'),
					hasRole: (role) => roles.includes(role),
				},
				query,
			);
		const start = (roles) => routeFor(roles)?.name;

		expect(start(['author', 'reviewer', 'manager'])).toBe(
			'dashboard.editorial',
		);
		expect(start(['author', 'reviewer'])).toBe('dashboard.reviewAssignments');
		expect(start(['author'])).toBe('dashboard.mySubmissions');
		expect(start(['reader'])).toBeUndefined();
		// Somebody comes back to the own account.
		expect(routeFor(['manager'], {workflowSubmissionId: '5', x: '1'})).toEqual({
			name: 'dashboard.editorial',
			query: {workflowSubmissionId: '5'},
		});
		expect(
			getSubmissionLists({can: () => true, hasRole: () => true}),
		).toHaveLength(3);
	});
});

describe('addresses in emails and bookmarks', () => {
	const signIn = (permissions, roles) =>
		useSessionStore().start({permissions, roles});

	beforeEach(() => {
		setActivePinia(createPinia());
		signIn(['useEditorialTools'], ['manager', 'author']);
	});

	const router = createRouter({
		history: createMemoryHistory(),
		routes: workRoutes.map(({component, ...route}) =>
			component ? {...route, component: {}} : route,
		),
	});

	test.each([
		['/workflow/access/12', '/dashboard/editorial?workflowSubmissionId=12'],
		[
			'/workflow/index/12/5',
			'/dashboard/editorial?workflowSubmissionId=12&workflowMenuKey=workflow_production',
		],
		[
			'/workflow/externalReview/12',
			'/dashboard/editorial?workflowSubmissionId=12&workflowMenuKey=workflow_review',
		],
		[
			'/authorDashboard/submission/12',
			'/dashboard/mySubmissions?workflowSubmissionId=12',
		],
		[
			'/dashboard/editorial?currentViewId=external-review&workflowSubmissionId=12&workflowMenuKey=workflow_3_4',
			'/dashboard/editorial?view=review&workflowSubmissionId=12&workflowMenuKey=workflow_review_4',
		],
		['/submissions', '/dashboard/editorial'],
		['/submission/wizard/2?submissionId=12', '/submission?id=12'],
		['/submission/wizard', '/submission/start'],
	])('%s leads to the submission', async (old, expected) => {
		await router.push(old);

		expect(router.currentRoute.value.fullPath).toBe(expected);
	});
	test('of the editors lead authors to their own page', async () => {
		const open = async (role) => {
			signIn([], [role]);
			await router.push('/dashboard');
			await router.push('/dashboard/editorial?workflowSubmissionId=12');
			return router.currentRoute.value.fullPath;
		};

		expect(await open('author')).toBe(
			'/dashboard/mySubmissions?workflowSubmissionId=12',
		);
		// Not a page for them. They are told so.
		expect(await open('reviewer')).toBe(
			'/dashboard/editorial?workflowSubmissionId=12',
		);
	});
});

test('findGroup() finds the group with an entry', () => {
	const tools = {key: 'tools'};
	const statistics = {key: 'statistics', items: [{key: 'statistics.users'}]};

	expect(findGroup([tools, statistics], 'statistics.users')).toBe(statistics);
	expect(findGroup([tools, statistics], 'tools')).toBe(tools);
	expect(findGroup([tools, statistics], null)).toBeUndefined();
});
