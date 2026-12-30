import {beforeAll, expect, test, vi} from 'vitest';
import {addSiteFields, toSiteRequest} from './siteForms.js';
import {getSiteTabs} from './siteTabs.js';

// They need a browser as soon as they are loaded.
vi.mock('@/managers/AnnouncementManager/AnnouncementManager.vue', () => ({
	default: {},
}));
vi.mock(
	'@/managers/AnnouncementTypeManager/AnnouncementTypeManager.vue',
	() => ({default: {}}),
);
vi.mock('@/managers/CustomBlockManager/CustomBlockManager.vue', () => ({
	default: {},
}));
vi.mock('@/managers/HighlightManager/HighlightManager.vue', () => ({
	default: {},
}));
vi.mock('@/managers/NavigationMenuManager/NavigationMenuManager.vue', () => ({
	default: {},
}));
vi.mock('@/managers/PluginManager/PluginManager.vue', () => ({default: {}}));
vi.mock('@/managers/SiteLanguageManager/SiteLanguageManager.vue', () => ({
	default: {},
}));
vi.mock('../settings/website/ThemeSettings.vue', () => ({default: {}}));
vi.mock('../settings/SettingsForm.vue', () => ({default: {}}));

beforeAll(() => {
	vi.stubGlobal('pkp', {localeKeys: {}, context: {currentLocale: 'en'}});
});

const getIds = (count, isEnabled = true) =>
	getSiteTabs({
		contexts: Array.from({length: count}, (_, id) => ({id, isEnabled})),
		hostedContextsUrl: '',
		siteApiUrl: '',
	}).map(({id, tabs}) => [id, tabs.map((tab) => tab.id)]);

test('a site with one context has only what is not about its own pages', () => {
	expect(getIds(1)).toEqual([
		[
			'setup',
			[
				'security',
				'languages',
				'bulkEmails',
				'statistics',
				'orcidSiteSettings',
			],
		],
		['plugins', ['installedPlugins']],
	]);
});

test('a site with pages of its own has all', () => {
	expect(getIds(0)).toEqual(getIds(2));
	expect(getIds(1, false)).toEqual(getIds(2));
	expect(getIds(2).map(([id]) => id)).toEqual([
		'setup',
		'appearance',
		'announcements',
		'plugins',
	]);
});

test('no context is chosen for the redirect', () => {
	expect(toSiteRequest({title: {}, redirectContextId: ''})).toEqual({
		title: {},
		redirectContextId: null,
	});
	expect(toSiteRequest({redirectContextId: 3})).toEqual({redirectContextId: 3});
	expect(
		toSiteRequest({title: {}}),
		'without public contexts there is no field',
	).toEqual({title: {}});
});

test('only where submissions are reviewed is there a question about reviewers', () => {
	const getFields = (stages) => {
		vi.stubGlobal('pkp', {...pkp, site: {stages}});
		const addFieldOptions = vi.fn();
		addSiteFields(
			{addFieldText: vi.fn(), addFieldSelect: vi.fn(), addFieldOptions},
			{},
			[],
		);
		return addFieldOptions.mock.calls.map(([name]) => name);
	};

	expect(getFields([{stage: 'review', isReview: true}])).toEqual([
		'disableSharedReviewerStatistics',
	]);
	expect(getFields([{stage: 'production', isReview: false}])).toEqual([]);
});

test('readers can only be sent to a public context', () => {
	const fields = {
		addFieldText: vi.fn(),
		addFieldSelect: vi.fn(),
		addFieldOptions: vi.fn(),
	};
	addSiteFields(fields, {}, [
		{id: 1, name: {en: 'Public'}, isEnabled: true},
		{id: 2, name: {en: 'Closed'}, isEnabled: false},
	]);
	const [name, {options}] = fields.addFieldSelect.mock.calls[0];
	expect(name).toBe('redirectContextId');
	expect(options.map(({value}) => value)).toEqual(['', 1]);
});
