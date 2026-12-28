import {http, HttpResponse} from 'msw';

const can = {update: true, delete: true, activate: true, copy: true};

const variables = [
	{name: 'contextName', description: "The journal's name"},
	{name: 'submissionTitle', description: 'The title of the submission'},
	{name: 'recipientName', description: 'The full name of the recipient'},
];

const stages = ['submission', 'review', 'copyediting', 'production'];
const userGroups = [
	{id: 1, name: {en: 'Journal editor'}, stages},
	{id: 2, name: {en: 'Copyeditor'}, stages: ['copyediting']},
	{id: 3, name: {en: 'Reviewer'}, stages: ['review']},
	{id: 4, name: {en: 'Author'}, stages},
];

const taskTemplate = (id, stage, title, values) => ({
	id,
	stage,
	title: {en: title},
	type: 'discussion',
	description: {en: '<p>Please look at {$submissionTitle}.</p>'},
	dueInterval: null,
	isAddedAutomatically: false,
	userGroupIds: null,
	can,
	...values,
});

const genre = (id, name, values) => ({
	id,
	name: {en: name},
	category: 'supplementary',
	isDependent: false,
	isSupplementary: true,
	isRequired: false,
	isEnabled: true,
	supportsFileVariants: false,
	can,
	...values,
});

const email = (key, name, values) => ({
	key,
	name,
	description: `This email is about: ${name}.`,
	groups: ['review'],
	sentBy: ['sectionEditor'],
	sentTo: ['reviewer'],
	allowsAdditionalTemplates: true,
	variables,
	...values,
});

const emailTemplate = (key, name, values) => ({
	key,
	name: {en: name},
	subject: {en: `${name} for {$submissionTitle}`},
	body: {en: '<p>Dear {$recipientName},</p>'},
	alternateTo: null,
	isCustomized: false,
	userGroupIds: null,
	...values,
});

/** What the API has on the pages with the settings of the workflow, by address */
export const workflowSettingsMock = {
	userGroups,
	'taskTemplates/variables': variables,
	taskTemplates: [
		taskTemplate(1, 'submission', 'Assign editor', {
			type: 'task',
			dueInterval: 'oneWeek',
			isAddedAutomatically: true,
		}),
		taskTemplate(2, 'review', 'Check the reviews', {userGroupIds: [1]}),
		taskTemplate(3, 'production', 'Galleys are complete'),
	],
	genres: [
		genre(1, 'Article Text', {
			category: 'document',
			isSupplementary: false,
			isRequired: true,
		}),
		genre(2, 'Data Set'),
		genre(3, 'Image', {category: 'artwork', isDependent: true}),
	],
	libraryFiles: [
		{
			id: 1,
			type: 'contract',
			name: {en: 'Copyright agreement'},
			description: {},
			fileName: 'agreement.pdf',
			isPublic: true,
			url: '#',
			can,
		},
		{
			id: 2,
			type: 'marketing',
			name: {en: 'Flyer'},
			description: {},
			fileName: 'flyer.png',
			isPublic: false,
			url: '#',
			can,
		},
	],
	reviewerRecommendations: [
		{
			id: 1,
			title: {en: 'Accept Submission'},
			type: 'approved',
			isActive: true,
			can,
		},
		{
			id: 2,
			title: {en: 'Decline Submission'},
			type: 'notApproved',
			isActive: false,
			can: {...can, update: false, delete: false},
		},
	],
	reviewForms: [
		{
			id: 1,
			title: {en: 'Standard form'},
			description: {en: '<p>For research articles</p>'},
			isActive: false,
			reviews: {open: 0, completed: 0},
			can,
		},
		{
			id: 2,
			title: {en: 'Form that is in use'},
			description: {},
			isActive: true,
			reviews: {open: 2, completed: 5},
			can: {...can, update: false, delete: false},
		},
	],
	'reviewForms/:id/elements': [
		{
			id: 1,
			question: {en: '<p>How new is it?</p>'},
			description: {},
			type: 'radioButtons',
			options: [{en: 'Very new'}, {en: 'Known for long'}],
			isRequired: true,
			isForAuthor: true,
			can,
		},
		{
			id: 2,
			question: {en: '<p>What could be better?</p>'},
			description: {en: '<p>In your own words</p>'},
			type: 'textarea',
			options: [],
			isRequired: false,
			isForAuthor: true,
			can,
		},
	],
	emails: [
		email('REVIEW_REQUEST', 'Review Request'),
		email('REVIEW_REMIND_AUTO', 'Review Reminder (Automated)', {
			sentBy: [],
			allowsAdditionalTemplates: false,
		}),
		email('USER_REGISTER', 'User Created', {
			groups: ['other'],
			sentTo: ['author', 'reader'],
		}),
	],
	emailTemplates: [
		emailTemplate('REVIEW_REQUEST', 'Review Request', {isCustomized: true}),
		emailTemplate('KIND_REQUEST', 'Kind request', {
			isCustomized: true,
			alternateTo: 'REVIEW_REQUEST',
			userGroupIds: [1],
		}),
	],
};

/** For `parameters.msw.handlers`: the lists with these addresses */
export function getWorkflowSettingsHandlers(...paths) {
	return paths.map((path) =>
		http.get(`*/${path}`, () =>
			HttpResponse.json({data: workflowSettingsMock[path]}),
		),
	);
}
