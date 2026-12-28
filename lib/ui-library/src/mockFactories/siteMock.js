import {http, HttpResponse} from 'msw';

const journal = (id, path, name, values) => ({
	id,
	path,
	isEnabled: true,
	isBeingDeleted: false,
	name: {en: name},
	acronym: {en: path.toUpperCase()},
	abbreviation: {},
	description: {},
	country: 'CA',
	contactName: 'Ramiro Vaca',
	contactEmail: 'rvaca@mailinator.com',
	thumbnail: {},
	primaryLocale: 'en',
	locales: ['en', 'fr_CA'],
	formLocales: ['en', 'fr_CA'],
	can: {update: true, delete: true, manageSettings: true},
	...values,
});

const language = (locale, name, nativeName, values) => ({
	locale,
	name,
	nativeName,
	isInstalled: true,
	isComplete: true,
	isEnabled: true,
	isPrimary: false,
	...values,
});

const job = (id, name, values) => ({
	id,
	name,
	queue: 'queue',
	attempts: 0,
	isRunning: false,
	createdAt: '2026-12-01T08:30:00+00:00',
	...values,
});

const failedJob = (id, name, error, obstacle = null) => ({
	id,
	name,
	queue: 'queue',
	connection: 'database',
	error,
	obstacle,
	can: {retry: !obstacle, delete: true},
	failedAt: '2026-12-01T09:00:00+00:00',
});

const field = (name, label, values) => ({
	name,
	label,
	description: '',
	type: 'string',
	isLocalized: false,
	isRequired: false,
	isReadOnly: false,
	isSecret: false,
	hasValue: true,
	options: [],
	isOpen: false,
	isOrdered: false,
	input: 'line',
	onlyIf: null,
	...values,
});

/** Answers of the API for the administration, by the end of their path */
const siteMock = {
	journals: [
		journal(1, 'publicknowledge', 'Journal of Public Knowledge'),
		journal(2, 'physics', 'Journal of Physics', {isEnabled: false}),
		journal(3, 'history', 'Old History', {
			isEnabled: false,
			isBeingDeleted: true,
		}),
	],
	countries: [
		{code: 'CA', name: 'Canada'},
		{code: 'CZ', name: 'Czechia'},
	],
	languages: [
		language('en', 'English', 'English', {isPrimary: true}),
		language('fr_CA', 'French (Canada)', 'Français (Canada)'),
		language('de', 'German', 'Deutsch', {isEnabled: false}),
		language('cs', 'Czech', 'Čeština', {isInstalled: false, isEnabled: false}),
	],
	jobs: [
		job(1, 'DeleteJournalJob', {isRunning: true, attempts: 1}),
		job(2, 'UpdateTombstones'),
	],
	failedJobs: [
		failedJob(8, 'SendMessage', 'Connection could not be established'),
		failedJob(7, 'UpdateTombstones', 'The server did not answer'),
		failedJob(
			6,
			'MetadataChangedJob',
			'The server did not answer',
			'This job cannot be run any more. It comes from an earlier version, or from a plugin that is switched off.',
		),
	],
	themes: [
		{
			name: 'eidos',
			title: 'Eidos',
			description: 'The look of the public website, with many options.',
			isActive: true,
		},
		{
			name: 'seaside',
			title: 'Seaside',
			description: 'Sand and shells.',
			isActive: false,
		},
	],
	system: {
		version: '4.0.0',
		latestVersion: {version: '4.0.1.0'},
		isUpdateAvailable: true,
		warnings: [
			'Emails and other jobs have been waiting for more than an hour.',
		],
	},
	'plugins/eidos/settings': {
		fields: [
			field('header', 'Header', {
				description: 'Choose the layout of the logo and the menus.',
				options: [
					{value: 'default', label: 'Default'},
					{value: 'boxed', label: 'Boxed Layout'},
				],
			}),
			field('tagline', 'Tagline', {isLocalized: true}),
		],
		values: {header: 'default', tagline: {en: 'Open to all'}},
	},
};

/** @param {...string} paths - Keys of siteMock */
export function getSiteHandlers(...paths) {
	return paths.map((path) =>
		http.get(`*/${path}`, () => {
			const data = siteMock[path];
			const total = data.length;
			return HttpResponse.json({
				data,
				meta: {page: 1, perPage: 30, lastPage: 1, total, isQueueReadable: true},
			});
		}),
	);
}
