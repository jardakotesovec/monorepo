import {http, HttpResponse} from 'msw';
import {getSubmissionMock} from './submissionMock';

/** A submission in copyediting, with files, people, tasks and a library, as API v2 answers to an editor. */

export const submission = getSubmissionMock({stage: 'copyediting'});

const url = 'https://mock/index.php/publicknowledge/file';

const genre = (name, more = {}) => ({
	id: 1,
	name: {en: name},
	category: 'document',
	isDependent: false,
	isSupplementary: false,
	supportsFileVariants: false,
	...more,
});

export function getFileMock(overrides = {}) {
	return {
		id: 1,
		submissionId: submission.id,
		fileStage: 'copyeditingDraft',
		reviewRoundId: null,
		reviewAssignmentId: null,
		name: {en: 'Manuscript.pdf'},
		genreId: 1,
		genre: genre('Article Text'),
		mimeType: 'application/pdf',
		supportsDependentFiles: false,
		uploader: {id: 2, name: 'Daniel Barnes'},
		createdAt: '2026-02-06T05:59:08+00:00',
		updatedAt: '2026-02-06T05:59:08+00:00',
		url,
		can: {
			update: true,
			revise: true,
			delete: true,
			copy: true,
			viewHistory: true,
		},
		...overrides,
	};
}

const files = [
	getFileMock({
		name: {
			en: 'a-very-long-name-with-all-the-remarks-of-the-whole-team-after-the-last-and-really-final-round-of-edits-second-version.docx',
		},
		mimeType:
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
	}),
	getFileMock({
		id: 2,
		name: {en: 'Measurements.csv'},
		mimeType: 'text/csv',
		genre: genre('Data Set', {isSupplementary: true}),
	}),
	getFileMock({
		id: 3,
		name: {en: 'Interview.mp3'},
		mimeType: 'audio/mpeg',
		genre: genre('Other', {isSupplementary: true}),
	}),
	getFileMock({id: 4, name: {en: 'Map.png'}, mimeType: 'image/png'}),
];

const participants = [
	['Daniel Barnes', 'Section editor', 'sectionEditor', {recommendOnly: false}],
	['Minoti Inoue', 'Section editor', 'sectionEditor', {recommendOnly: true}],
	['Catherine Turner', 'Copyeditor', 'assistant'],
	['Zita Woods', 'Author', 'author'],
].map(([name, group, role, more], i) => ({
	id: i + 1,
	userId: i + 2,
	name,
	username: name.toLowerCase().replace(/^(.).* /, '$1'),
	initials: name.replace(/[^A-Z]/g, ''),
	userGroup: {id: i + 5, name: {en: group}, role},
	stages: ['submission', 'review', 'copyediting', 'production'],
	isActive: true,
	recommendOnly: null,
	canChangeMetadata: false,
	can: {
		changeRecommendOnly: role === 'sectionEditor',
		changeMetadataAccess: true,
		impersonate: true,
		delete: true,
	},
	...more,
}));

const people = participants.map(({userId, name, username, userGroup}) => ({
	id: userId,
	name,
	username,
	roles: [userGroup.name],
	reviews: [],
}));

export function getTaskMock(overrides = {}) {
	return {
		id: 1,
		type: 'discussion',
		stage: 'copyediting',
		status: 'inProgress',
		isOverdue: false,
		title: 'Which spelling do we use?',
		dueDate: null,
		createdAt: '2026-02-06T05:59:08+00:00',
		startedAt: '2026-02-06T05:59:08+00:00',
		closedAt: null,
		creator: people[0],
		starter: people[0],
		responsibleId: null,
		participants: people,
		messageCount: 1,
		latestEvents: [
			{
				type: 'notePosted',
				occurredAt: '2026-02-06T05:59:08+00:00',
				text: 'dbarnes (Journal editor) posted a response on 2026-02-06',
			},
			{
				type: 'created',
				occurredAt: '2026-02-05T05:59:08+00:00',
				text: 'Discussion created by dbarnes (Journal editor) on 2026-02-05',
			},
		],
		messages: [
			{
				id: 1,
				isFirst: true,
				text: '<p>British or American?</p>',
				author: people[0],
				createdAt: '2026-02-06T05:59:08+00:00',
				files: [
					getFileMock({
						id: 9,
						name: {en: 'Spelling.txt'},
						mimeType: 'text/plain',
					}),
				],
				can: {delete: false},
			},
		],
		can: {
			update: true,
			updateText: true,
			delete: true,
			start: false,
			close: true,
			reopen: false,
			reply: true,
			viewHistory: true,
		},
		...overrides,
	};
}

const task = {type: 'task', responsibleId: 4, dueDate: '2026-03-01'};
const tasks = [
	getTaskMock(),
	getTaskMock({id: 2, ...task, title: 'Check the figures', status: 'pending'}),
	getTaskMock({
		id: 3,
		...task,
		title: 'Correct the English',
		isOverdue: true,
	}),
	getTaskMock({id: 4, ...task, title: 'Write to the author', status: 'closed'}),
];

const taskTemplates = [
	{
		id: 1,
		type: 'task',
		title: 'Check the references',
		text: '<p>Please check all references.</p>',
		dueDate: '2026-03-01',
	},
	{
		id: 2,
		type: 'discussion',
		title: 'Questions to the author',
		text: '<p>We have some questions about the text.</p>',
		dueDate: null,
	},
];

const libraryFiles = [
	{
		id: 1,
		type: 'contract',
		name: {en: 'Agreement with the author'},
		description: {},
		fileName: 'Agreement.pdf',
		mimeType: 'application/pdf',
		isPublic: false,
		publicUrl: null,
		createdAt: '2026-02-06T05:59:08+00:00',
		url,
		can: {update: true, delete: true},
	},
];

const activity = [
	{
		kind: 'email',
		id: 3,
		type: 'email',
		text: 'An email has been sent: Your submission has been accepted',
	},
	{
		kind: 'event',
		id: 2,
		type: 'metadataUpdated',
		text: 'The metadata was edited by dbarnes.',
		hasChanges: true,
	},
	{
		kind: 'event',
		id: 1,
		type: 'fileUploaded',
		text: 'A file "Manuscript.pdf" was uploaded by zwoods.',
		fileUrl: url,
	},
].map((entry) => ({
	occurredAt: '2026-02-06T05:59:08+00:00',
	failedAt: null,
	actor: 'Daniel Barnes',
	hasChanges: false,
	...entry,
}));

/** What an email can begin with, see utils/letter.js */
export const letter = {
	hint: 'Send an email to the authors to let them know that their submission has been accepted for publication.',
	isRequired: false,
	recipients: [{id: 5, name: 'Zita Woods'}],
	templates: [
		{
			key: 'EDITOR_DECISION_ACCEPT',
			name: {en: 'Submission Accepted', fr_CA: 'Soumission acceptée'},
			subject: {
				en: 'Your submission has been accepted to {$contextName}',
				fr_CA: 'Votre soumission a été acceptée dans {$contextName}',
			},
			body: {
				en: '<p>Dear {$recipientName},</p><p>I am pleased to inform you that we have decided to accept your submission without further revision.</p>',
				fr_CA:
					'<p>Bonjour {$recipientName},</p><p>Notre décision est d’accepter votre soumission.</p>',
			},
		},
	],
	variables: {
		en: {
			contextName: 'Journal of Public Knowledge',
			recipientName: 'Zita Woods',
		},
		fr_CA: {
			contextName: 'Journal de la connaissance du public',
			recipientName: 'Zita Woods',
		},
	},
	placeholders: [
		{name: 'contextName', description: "The journal's name"},
		{name: 'recipientName', description: 'The full name of the recipient'},
	],
	attachableFileStages: ['reviewFile', 'reviewRevision'],
};

export const decision = {
	type: 'accept',
	label: 'Accept Submission',
	description:
		'This submission will be accepted for publication and sent for copyediting.',
	isRecommendation: false,
	obstacle: null,
	reviewRoundId: 4,
	completed: {
		label: 'Submission Accepted',
		description: 'The submission has been accepted for publication.',
	},
	fee: {amount: '100.00', currency: 'CAD'},
	letters: {
		authors: letter,
		reviewers: {
			...letter,
			recipients: [
				{id: 7, name: 'Paul Hudson'},
				{id: 8, name: 'Aisla McCrae'},
			],
		},
		editors: null,
	},
	files: {
		hint: 'Select files that should be sent to the copyediting stage.',
		fileStage: 'copyeditingDraft',
		lists: [
			{
				fileStage: 'reviewRevision',
				isSelected: true,
				files: [getFileMock({fileStage: 'reviewRevision'})],
			},
		],
	},
};

const answer = (data, meta) => () => HttpResponse.json({data, meta});

/** @param {Object} [data] - `files`, `participants`, `tasks`, `libraryFiles`, `activity`, `decision` to answer something else */
export function getEditingHandlers(data = {}) {
	const lists = {
		files,
		participants,
		tasks,
		libraryFiles,
		activity,
		decision,
		...data,
	};
	const all = {update: true, delete: true, create: true, discuss: true};

	return [
		http.get(
			'*/submissions/:id/files',
			answer(lists.files, {
				canAddTo: ['copyeditingDraft'],
				languages: ['en'],
			}),
		),
		http.get(
			'*/submissions/:id/participants',
			answer(lists.participants, {userGroups: [], can: all}),
		),
		http.get('*/submissions/:id/tasks', answer(lists.tasks)),
		http.get('*/submissions/:id/tasks/:task', ({params}) =>
			HttpResponse.json({
				data: lists.tasks.find(({id}) => id === Number(params.task)),
			}),
		),
		http.get('*/submissions/:id/taskTemplates', answer(taskTemplates)),
		http.get('*/submissions/:id/taskCandidates', answer(people)),
		http.get('*/libraryFiles', answer(lists.libraryFiles)),
		http.get(
			'*/submissions/:id/activity',
			answer(lists.activity, {page: 1, perPage: 30, lastPage: 1, total: 3}),
		),
		http.get('*/submissions/:id/notes', answer([])),
		http.get('*/submissions/:id/reviewRounds', answer([])),
		http.get(
			'*/submissions/:id/possibleDecisions/:type',
			answer(lists.decision),
		),
		http.post('*/submissions/:id/decisions', answer({id: 1})),
		http.get('*/submissions/:id', answer(submission)),
		http.get(
			'*/emailTemplates',
			answer(letter.templates, {page: 1, perPage: 10, lastPage: 1, total: 1}),
		),
		http.post('*/uploads', answer({id: 1, name: 'Text.pdf', size: 100})),
	];
}
