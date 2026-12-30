import {expect, it, vi} from 'vitest';
import {submittingOfAuthors, workflowOfAuthors} from './posting.js';

vi.mock('@/utils/i18n', () => ({
	t: (key, params) => [key, ...Object.values(params ?? {})].join(' '),
	localize: (texts, locale) => texts[locale],
	localizeSubmission: vi.fn(),
	tk: (key) => key,
}));
vi.mock('@/stores/sessionStore', () => ({
	useSessionStore: () => ({context: {name: 'Moss & Co'}}),
}));

const posted = {id: 1, status: 'published'};
const queued = {id: 2, status: 'queued', can: {publish: true}};
const args = (submission = {}) => ({
	isEditorial: false,
	selection: {page: 'workflow'},
	submission: {
		publications: [posted, queued],
		can: {createVersion: true},
		...submission,
	},
	publication: queued,
});

it('gives authors who can post the way to a new version, and to posting it', () => {
	const {getMenuItems, getActionItems, getPublicationControlsRight} =
		workflowOfAuthors;
	const menu = [{key: 'workflow'}, {key: 'publication', items: []}];

	expect(getMenuItems(menu, args())[1].items[0].action).toBe('versionCreate');
	expect(getActionItems([], args())[0].props.actionArgs).toBe(
		'publication_2_titleAbstract',
	);
	expect(getPublicationControlsRight([], args())[0].props.action).toBe(
		'publicationPublish',
	);

	expect(getActionItems([], args({publications: [posted]}))).toEqual([]);
	const others = args({can: {createVersion: false}});
	expect(getMenuItems(menu, others)).toBe(menu);
	expect(getActionItems([], others)).toEqual([]);
	expect(
		getPublicationControlsRight([], {
			...others,
			publication: {...queued, can: {publish: false}},
		}),
	).toEqual([]);
});

it('leaves the pages of the editorial team as they are', () => {
	Object.values(workflowOfAuthors).forEach((extend) =>
		expect(
			extend([], {...args({takenOffline: true}), isEditorial: true}),
		).toEqual([]),
	);
});

it('says why there is no button any more', () => {
	const [message] = workflowOfAuthors.getPrimaryItems(
		[],
		args({takenOffline: true}),
	);
	expect(message.props.text).toBe('submission.takenOffline');
	expect(workflowOfAuthors.getPrimaryItems([], args())).toEqual([]);
});

it('says in the wizard who posts it', () => {
	const {getConfirmation, getOutcome} = submittingOfAuthors;
	const publication = (postOnceSubmitted) => ({
		publication: {
			title: {en: 'Moss'},
			locale: 'en',
			can: {postOnceSubmitted},
		},
		submissionUrl: '/moss/dashboard',
	});

	expect(getConfirmation('A moderator', publication(false))).toBe(
		'A moderator',
	);
	expect(getConfirmation('A moderator', publication(true))).toBe(
		'submission.wizard.confirmSubmit.canPublish Moss Moss &amp; Co',
	);
	expect(getOutcome({hasLinks: true}, publication(false)).hasLinks).toBe(true);
	expect(getOutcome({hasLinks: true}, publication(true))).toEqual({
		text: 'submission.submit.complete.canPost /moss/dashboard',
		hasLinks: false,
	});
});
