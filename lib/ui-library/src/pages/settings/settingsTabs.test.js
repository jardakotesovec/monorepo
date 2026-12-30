import {afterEach, expect, test, vi} from 'vitest';
import {app, defineApp} from '@/app/app.js';
import {getSettingsTabs} from './settingsTabs.js';

vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({tk: (key) => key}),
}));
vi.mock('@/utils/i18n', () => ({t: (key) => key}));
vi.mock('./settingsFormTab.js', () => ({
	formTab: (id, label, form) => ({id, label, form}),
}));

const {settingsTabs} = app;
afterEach(() => defineApp({settingsTabs}));

const known = {
	contact: () => ({id: 'contact'}),
	statistics: () => false,
};

function tabsOf(context) {
	defineApp({settingsTabs: {context}});
	return getSettingsTabs('context', known);
}

test('an application chooses tabs of the library and adds its own', () => {
	const component = {};

	expect(
		tabsOf([
			'contact',
			{id: 'sections', labelKey: 'section.sections', component},
			{id: 'posting', labelKey: 'manager.posting', form: {group: 'posting'}},
			'statistics',
		]),
	).toEqual([
		{id: 'contact'},
		{id: 'sections', label: 'section.sections', component},
		{id: 'posting', label: 'manager.posting', form: {group: 'posting'}},
	]);
});

test('a name that the library does not have is a mistake', () => {
	expect(() => tabsOf(['contacts'])).toThrow('contacts');
});
