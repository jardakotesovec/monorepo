import {http, HttpResponse} from 'msw';

const can = {update: true, delete: true};

const menuItem = (id, type, name, values) => ({
	id,
	type,
	name,
	path: null,
	title: {},
	content: {},
	remoteUrl: {},
	queryParams: {},
	condition: null,
	can,
	...values,
});

const language = (locale, name, nativeName, values) => ({
	locale,
	name,
	nativeName,
	isInstalled: true,
	isOnWebsite: true,
	isInForms: true,
	isOfferedForSubmissions: true,
	isForSubmissions: true,
	isForSubmissionMetadata: true,
	isPrimary: false,
	isSubmissionDefault: false,
	can: {restore: false},
	...values,
});

const section = (id, title, values) => ({
	id,
	title: {en: title},
	abbreviation: {en: title.slice(0, 3).toUpperCase()},
	policy: {},
	identifyType: {},
	reviewFormId: null,
	wordCount: null,
	isInactive: false,
	editors: [],
	can,
	...values,
});

const setting = (name, type, label, values) => ({
	name,
	type,
	label,
	description: null,
	options: [],
	isLocalized: false,
	isRequired: false,
	isReadOnly: false,
	isSecret: false,
	hasValue: false,
	...values,
});

/** What else the API says about some of the lists */
const meta = {
	navigationMenus: {
		areas: {primary: 'Main menu', user: 'Account menu'},
	},
	plugins: {unreadable: []},
};

/** What the API has on the pages with the settings of the journal and its website, by address */
export const journalSettingsMock = {
	assignableEditors: [
		{
			userId: 1,
			name: 'Daniel Barnes',
			userGroupId: 3,
			userGroupName: {en: 'Journal editor'},
		},
	],
	reviewForms: [],
	sections: [
		section(1, 'Articles', {
			editors: [{userId: 1, userGroupId: 3, name: 'Daniel Barnes'}],
		}),
		section(2, 'Reviews', {isInactive: true}),
	],
	contributorRoles: [
		{id: 1, name: {en: 'Author'}, identifier: 'AUTHOR', can},
		{id: 2, name: {en: 'Translator'}, identifier: 'TRANSLATOR', can},
	],
	customBlocks: [
		{
			key: 'custom-1',
			title: {en: 'Our Partners'},
			content: {en: '<p>The Library</p>'},
			showTitle: true,
		},
	],
	navigationMenus: [
		{
			id: 1,
			title: 'Primary Navigation Menu',
			area: 'primary',
			items: [
				{itemId: 1, children: []},
				{itemId: 2, children: [{itemId: 3}]},
			],
			can,
		},
	],
	navigationMenuItems: [
		menuItem(1, 'current', 'Current'),
		menuItem(2, 'about', 'About'),
		menuItem(3, 'contact', 'Contact', {
			condition: 'Only shown when there is a contact.',
		}),
		menuItem(4, 'custom', 'Our Team', {
			title: {en: 'Our Team'},
			path: 'team',
			content: {en: '<p>Write to {$contactEmail}.</p>'},
		}),
	],
	'navigationMenuItems/types': [
		{
			type: 'custom',
			title: 'Custom Page',
			description: 'Create a custom page on your site.',
			condition: null,
			choices: [],
		},
		{
			type: 'remoteUrl',
			title: 'Remote URL',
			description: 'Link to any URL on another site.',
			condition: null,
			choices: [],
		},
		{
			type: 'about',
			title: 'About the Journal',
			description: 'Link to a page about the journal.',
			condition: 'Only shown when there is a text about the journal.',
			choices: [],
		},
		{
			type: 'NMI_TYPE_SERIES',
			title: 'Series',
			description: 'Link to a series.',
			condition: null,
			choices: [
				{value: '3', title: 'History'},
				{value: '5', title: 'Psychology'},
			],
		},
	],
	'settings/contact': {
		contactName: 'Ramiro Vaca',
		contactEmail: 'rvaca@example.org',
		supportName: 'Ramiro Vaca',
		supportEmail: 'rvaca@example.org',
		supportPhone: null,
	},
	languages: [
		language('en', 'English', 'English', {
			isPrimary: true,
			isSubmissionDefault: true,
		}),
		language('fr_CA', 'French (Canada)', 'Français (Canada)', {
			isOfferedForSubmissions: false,
			isForSubmissions: false,
			isForSubmissionMetadata: false,
		}),
		language('cs', 'Czech', 'Čeština', {
			isInstalled: false,
			isOnWebsite: false,
			isInForms: false,
		}),
	],
	'languages/available': [
		{locale: 'de', name: 'German', nativeName: 'Deutsch'},
		{locale: 'es', name: 'Spanish', nativeName: 'Español'},
	],
	highlights: [
		{
			id: 1,
			title: {en: 'Call for <em>papers</em>'},
			description: {en: '<p>Send us your best work.</p>'},
			url: 'https://example.org/call',
			urlText: {en: 'Read More'},
			image: null,
			can,
		},
		{
			id: 2,
			title: {en: 'A new editor'},
			description: {},
			url: 'https://example.org/editor',
			urlText: {en: 'Read More'},
			image: null,
			can,
		},
	],
	announcements: [
		{
			id: 1,
			typeId: 1,
			title: {en: 'Annual meeting'},
			descriptionShort: {en: '<p>We meet in May.</p>'},
			description: {en: '<p>Everybody is welcome.</p>'},
			image: null,
			postedAt: '2026-04-01T10:00:00+00:00',
			expiryDate: '2026-06-01',
			isActive: true,
			can,
		},
	],
	announcementTypes: [{id: 1, name: {en: 'Events'}, can}],
	institutions: [
		{
			id: 1,
			name: {en: 'University of Examples'},
			ror: 'https://ror.org/03yrm5c26',
			ipRanges: ['10.0.0.1', '10.1.*.*'],
			can,
		},
	],
	plugins: [
		{
			name: 'greeting',
			title: 'Greeting',
			description: 'Greets readers on the homepage.',
			version: '1.2.0',
			isEnabled: true,
			isSiteWide: false,
			isBroken: false,
			can: {update: true, manageSettings: true},
		},
		{
			name: 'archive',
			title: 'Archive',
			description: 'Sends what is published to an archive.',
			version: '2.0.1',
			isEnabled: true,
			isSiteWide: true,
			isBroken: false,
			can: {update: false, manageSettings: false},
		},
		{
			name: 'counter',
			title: 'Counter',
			description: null,
			version: '0.9.0',
			isEnabled: true,
			isSiteWide: false,
			isBroken: true,
			can: {update: true, manageSettings: false},
		},
	],
	'plugins/greeting/settings': {
		fields: [
			setting('greeting', 'string', 'Greeting', {
				isLocalized: true,
				isRequired: true,
			}),
			setting('size', 'string', 'Size', {
				options: [
					{value: 'small', label: 'Small'},
					{value: 'large', label: 'Large'},
				],
			}),
			setting('hosts', 'list', 'Hosts'),
			setting('showBox', 'boolean', 'Show a box'),
			setting('apiKey', 'string', 'API key', {
				isRequired: true,
				isSecret: true,
				hasValue: true,
			}),
		],
		values: {
			greeting: {en: 'Welcome'},
			size: 'small',
			hosts: ['example.org'],
			showBox: true,
		},
	},
};

/** For `parameters.msw.handlers`: what is at these addresses */
export function getJournalSettingsHandlers(...paths) {
	return paths.map((path) =>
		http.get(`*/${path}`, () => {
			const data = journalSettingsMock[path];
			return HttpResponse.json({
				data,
				meta: {total: data.length, ...meta[path]},
			});
		}),
	);
}
