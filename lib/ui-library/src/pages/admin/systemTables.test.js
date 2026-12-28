import {beforeAll, describe, expect, test, vi} from 'vitest';
import {formatBytes, formatSetting, getSystemTables} from './systemTables.js';

beforeAll(() => {
	vi.stubGlobal('pkp', {
		localeKeys: new Proxy({}, {get: (_, key) => key}),
	});
});

test('sizes are written in a unit that can be read', () => {
	expect(formatBytes(0)).toBe('0 B');
	expect(formatBytes(1536)).toBe('1.5 KB');
	expect(formatBytes(32621109248)).toBe('30.4 GB');
	expect(formatBytes(5 * 1024 ** 5)).toBe('5120 TB');
});

test('settings are written for people', () => {
	expect(formatSetting(true)).toBe('common.yes');
	expect(formatSetting(false)).toBe('common.no');
	expect(formatSetting(0)).toBe('0');
	expect(formatSetting(null)).toBe('—');
	expect(formatSetting([])).toBe('—');
	expect(formatSetting(['a.org', 'b.org'])).toBe('a.org, b.org');
});

describe('getSystemTables', () => {
	const getTables = () =>
		getSystemTables(
			{
				server: {php: '8.4.11'},
				extensions: {gd: true, intl: false, zip: true},
				storage: {
					private: {isWritable: true, freeBytes: 1024},
					public: {isWritable: false, freeBytes: null},
				},
				queue: {waiting: 0, oldestAt: null, failed: 2},
				settings: {'app.debug': false},
			},
			{formatShortDateTime: (date) => date},
		);
	const valueOf = (name) =>
		getTables()
			.flatMap(({facts}) => facts)
			.find((fact) => fact.name === name).value;

	test('missing extensions are apart from the others', () => {
		expect(valueOf('admin.server.extensions')).toBe('gd, zip');
		expect(valueOf('admin.server.missingExtensions')).toBe('intl');
	});

	test('a directory without a known size only says whether it can be written', () => {
		expect(valueOf('admin.storage.private')).toBe(
			'admin.storage.writable, admin.storage.free',
		);
		expect(valueOf('admin.storage.public')).toBe('admin.storage.notWritable');
	});

	test('an empty queue has no oldest job', () => {
		expect(valueOf('admin.jobs.waiting')).toBe('0');
		expect(valueOf('admin.jobs.oldest')).toBe('—');
	});
});
