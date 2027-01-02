import {beforeAll, describe, expect, test, onTestFinished, vi} from 'vitest';

/** The modules read the messages when they are loaded, so they come after them. */
let config, navigation, status, groupDecisions, lastOfEveryEditor, defineApp;

beforeAll(async () => {
	vi.stubGlobal('pkp', {
		localeKeys: new Proxy(
			{},
			{
				get: (_, key) =>
					key === 'semicolon' ? '{$label}:' : `${key}{$stage}{$number}`,
			},
		),
	});
	let app;
	({app, defineApp} = await import('@/app/app.js'));
	const jats = {
		tab: 'jats',
		labelKey: 'jats',
		isShown: (args) => args.isEditorial,
	};
	const galleys = {
		tab: 'galleys',
		labelKey: 'galleys',
		isShown: (args) => !args.isEditorial,
	};
	defineApp({publicationTabs: [...app.publicationTabs, jats, galleys]});
	const configModule = await import('./useWorkflowConfig');
	const {useWorkflowNavigation} = await import('./useWorkflowNavigation');
	const {useWorkflowStatus} = await import('./useWorkflowStatus');
	({lastOfEveryEditor} = await import('./useRecommendations'));
	({groupDecisions} = configModule);
	config = configModule.useWorkflowConfig();
	navigation = useWorkflowNavigation();
	status = useWorkflowStatus();
});

const publication = {id: 5, status: 'queued', versionName: 'Version 1'};
const round = (id, changes = {}) => ({
	id,
	stage: 'review',
	round: id,
	isCurrent: true,
	status: 'pendingReviews',
	statusText: 'Waiting',
	reviews: {active: 1, submitted: 0, confirmed: 0, required: 0},
	authorResponse: {},
	can: {},
	...changes,
});

function page({
	stage = 'submission',
	selection,
	isEditorial = true,
	can = {},
	stageNames = ['submission', 'review', 'copyediting', 'production'],
	openStages = stageNames,
	submission = {},
	...rest
} = {}) {
	return {
		submission: {
			id: 1,
			stage,
			status: 'queued',
			publications: [publication],
			currentPublication: {id: 5},
			reviewRound: rest.reviewRounds?.length ? {id: 1} : null,
			notices: [],
			stages: stageNames.map((name) => ({
				stage: name,
				label: name,
				hasRounds: !!rest.reviewRounds?.some((round) => round.stage === name),
				can: {
					view: openStages.includes(name),
					viewWorkflow: isEditorial && openStages.includes(name),
				},
			})),
			can: {viewDetails: true, createVersion: isEditorial, ...can},
			...submission,
		},
		isEditorial,
		reviewRounds: [],
		reviewRound: null,
		publication: null,
		decisions: [],
		features: {},
		selection: selection ?? {page: 'workflow', stage},
		...rest,
	};
}

const names = (items) =>
	items.map(({component, props}) => props.namespace ?? component);
const decision = (type, changes = {}) => ({
	type,
	like: type,
	label: type,
	...changes,
});

describe('the menu', () => {
	const keys = (args) =>
		navigation
			.getMenuItems(args)
			.flatMap(({items}) => items.flatMap((item) => item.items ?? item))
			.map(({key}) => key);

	test('authors see the parts of a version that are theirs', () => {
		const args = page({
			isEditorial: false,
			features: {citations: true},
		});

		expect(keys(args)).toEqual([
			'workflow_submission',
			'workflow_review',
			'workflow_copyediting',
			'workflow_production',
			'publication_5_titleAbstract',
			'publication_5_contributors',
			'publication_5_metadata',
			'publication_5_citations',
			'publication_5_media',
			'publication_5_galleys',
		]);
	});

	test('editors who do not work in the production do not see what belongs to it', () => {
		const all = keys(page());
		const some = keys(page({openStages: ['submission', 'review']}));

		expect(all).toContain('publication_5_license');
		expect(all).toContain('publication_create_new_version');
		expect(some).toContain('publication_5_jats');
		expect(some).not.toContain('publication_5_license');
	});

	test('every round of reviews has an entry', () => {
		const args = page({
			stage: 'review',
			reviewRounds: [round(1, {isCurrent: false}), round(2)],
		});

		expect(keys(args)).toContain('workflow_review_1');
		expect(keys(args)).toContain('workflow_review_2');
		expect(keys(args)).not.toContain('workflow_review');
	});

	test('an application can have two reviews, each with its own rounds', () => {
		const stageNames = ['submission', 'internalReview', 'review'];
		const {site} = pkp;
		pkp.site = {
			stages: stageNames.map((stage) => ({
				stage,
				label: stage,
				isReview: stage !== 'submission',
			})),
		};
		onTestFinished(() => (pkp.site = site));
		const internal = round(1, {stage: 'internalReview', isCurrent: false});
		const args = page({
			stage: 'review',
			stageNames: [...stageNames, 'production'],
			features: {},
			reviewRounds: [internal, round(2)],
		});

		expect(keys(args).slice(0, 3)).toEqual([
			'workflow_submission',
			'workflow_internalReview_1',
			'workflow_review_2',
		]);
		expect(navigation.getInitialItemKey(args)).toBe('workflow_review_2');
		expect(
			navigation.getInitialItemKey(
				page({stage: 'internalReview', reviewRounds: [round(1)]}),
			),
		).toBe('workflow_internalReview_1');
		expect(
			names(
				config.getPrimaryItems({
					...args,
					selection: {page: 'workflow', stage: 'internalReview'},
					reviewRound: internal,
				}),
			),
		).toContain('INTERNAL_REVIEW_FILES');
	});

	test('a submission opens where the work is', () => {
		const open = (args) => navigation.getInitialItemKey(page(args));

		expect(open({stage: 'submission'})).toBe('workflow_submission');
		expect(
			open({
				stage: 'review',
				reviewRounds: [round(1, {isCurrent: false}), round(2)],
			}),
		).toBe('workflow_review_2');
		expect(open({stage: 'production'})).toBe('workflow_production');
		expect(open({stage: 'production', submission: {status: 'scheduled'}})).toBe(
			'publication_5_titleAbstract',
		);
		expect(open({stage: 'done', submission: {status: 'published'}})).toBe(
			'publication_5_titleAbstract',
		);
		expect(open({stage: 'done'})).toBe('workflow_production');
		// There it can be taken back or deleted.
		expect(open({stage: 'production', submission: {status: 'declined'}})).toBe(
			'workflow_production',
		);
	});
});

describe('the boxes', () => {
	test('a stage that is not open says so, and nothing else', () => {
		const args = page({openStages: []});

		expect(names(config.getPrimaryItems(args))).toEqual(['WorkflowMessage']);
		expect(config.getSecondaryItems(args)).toEqual([]);
		expect(config.getActionItems(args)).toEqual([]);
	});

	test('a stage that was not reached has only its status and the participants', () => {
		const args = page({selection: {page: 'workflow', stage: 'copyediting'}});

		expect(names(config.getPrimaryItems(args))).toEqual([
			'WorkflowLanguage',
			'WorkflowStatus',
		]);
		expect(names(config.getSecondaryItems(args))).toEqual([
			'ParticipantManager',
		]);
	});

	test('editors who do not manage reviews get no list of the reviewers', () => {
		const args = (reviews) => {
			const reviewRound = round(1, {reviews});
			return page({stage: 'review', reviewRounds: [reviewRound], reviewRound});
		};

		expect(names(config.getPrimaryItems(args({})))).toContain(
			'ReviewerManager',
		);
		expect(names(config.getPrimaryItems(args(null)))).not.toContain(
			'ReviewerManager',
		);
	});

	test('authors do not see the files the editors work with', () => {
		const args = page({stage: 'copyediting', isEditorial: false});

		expect(names(config.getPrimaryItems(args))).toEqual([
			'WorkflowLanguage',
			'WorkflowStatus',
			'DiscussionManager',
			'COPYEDITED_FILES',
		]);
	});

	test('an application can do without lists of files', () => {
		const production = () =>
			names(config.getPrimaryItems(page({stage: 'production'})));
		expect(production()).toContain('PRODUCTION_READY_FILES');

		defineApp({hasWorkflowFiles: false});
		onTestFinished(() => defineApp({hasWorkflowFiles: true}));
		expect(production()).not.toContain('PRODUCTION_READY_FILES');
		expect(production()).toContain('DiscussionManager');
	});

	test('authors upload revisions while they are asked for, in the present round', () => {
		const actions = (changes) => {
			const reviewRound = round(1, changes);
			return config.getActionItems(
				page({
					stage: 'review',
					isEditorial: false,
					reviewRounds: [reviewRound],
					reviewRound,
				}),
			);
		};

		expect(actions({status: 'revisionsRequested'})).toHaveLength(1);
		expect(actions({status: 'resubmissionSubmitted'})).toHaveLength(1);
		expect(actions({status: 'pendingReviews'})).toHaveLength(0);
		expect(
			actions({status: 'revisionsRequested', isCurrent: false}),
		).toHaveLength(0);
	});

	test('authors still see whom they suggested as reviewers', () => {
		const panels = (args) =>
			names(config.getSecondaryItems(page({isEditorial: false, ...args})));
		const features = {reviewerSuggestions: true};

		expect(panels({features})).toEqual(['ReviewerSuggestionManager']);
		expect(panels({features, stage: 'review'})).toEqual([]);
		expect(panels({})).toEqual([]);
	});

	test('authors respond while they can, and see the response afterwards', () => {
		const shows = (changes) => {
			const reviewRound = round(1, changes);
			return names(
				config.getPrimaryItems(
					page({
						stage: 'review',
						isEditorial: false,
						reviewRounds: [reviewRound],
						reviewRound,
					}),
				),
			).includes('AuthorResponseManager');
		};

		expect(shows({can: {submitAuthorResponse: true}})).toBe(true);
		expect(
			shows({
				status: 'revisionsSubmitted',
				authorResponse: {submittedAt: '2026-01-01T10:00:00+00:00'},
			}),
		).toBe(true);
		expect(shows({status: 'pendingReviews'})).toBe(false);
	});
});

test('the language of the article can change while there is one version and no reader has seen it', () => {
	const getLanguage = (changes = {}, args = {}) =>
		config
			.getPublicationControlsLeft(
				page({can: {changeLanguage: true}, publication, ...args, ...changes}),
			)
			.find(({component}) => component === 'WorkflowLanguage')?.props;

	expect(getLanguage().canChange).toBe(true);
	expect(getLanguage({can: {}}).canChange).toBeFalsy();
	expect(
		getLanguage({publication: {...publication, status: 'scheduled'}}).canChange,
	).toBe(false);
	expect(
		getLanguage({submission: {publications: [publication, publication]}})
			.canChange,
	).toBe(false);
	expect(getLanguage({isEditorial: false})).toBeUndefined();
});

describe('the decisions', () => {
	const decisions = [
		decision('requestRevisions'),
		decision('requestResubmission'),
		decision('accept'),
	];

	test('the two ways to ask for revisions share a button', () => {
		expect(groupDecisions(decisions).map((group) => group.length)).toEqual([
			2, 1,
		]);
	});

	test('they are offered in the present round only', () => {
		const actions = (isCurrent) => {
			const reviewRound = round(1, {isCurrent});
			return names(
				config.getActionItems(
					page({
						stage: 'review',
						reviewRounds: [reviewRound],
						reviewRound,
						decisions,
					}),
				),
			);
		};

		expect(actions(true)).toEqual([
			'WorkflowDecisionButton',
			'WorkflowDecisionButton',
		]);
		expect(actions(false)).toEqual([]);
	});

	test('the ways out of the end and back are in the header', () => {
		const args = page({
			stage: 'done',
			selection: {page: 'workflow', stage: 'production'},
			decisions: [decision('returnToWorkflow')],
			can: {createVersion: false},
		});

		expect(config.getActionItems(args)).toEqual([]);
		expect(config.getHeaderItems(args).at(-1).props.label).toBe(
			'returnToWorkflow',
		);
	});

	test('the article is viewed when it is done, before and after that it is a preview', () => {
		const url = '/article';
		const previewUrl = '/preview';
		const links = (stage, status, article) =>
			config
				.getHeaderItems(
					page({
						stage,
						submission: {status, publications: [{...publication, ...article}]},
					}),
				)
				.map(({props}) => props.href)
				.filter(Boolean);

		expect(links('done', 'published', {url})).toEqual([url]);
		expect(links('production', 'queued', {url})).toEqual([url]);
		expect(links('copyediting', 'queued', {previewUrl})).toEqual([previewUrl]);
		expect(links('submission', 'queued', {url})).toEqual([]);
		expect(links('review', 'queued', {previewUrl})).toEqual([]);
	});

	test('managers schedule from the production once it was reached', () => {
		const labels = (stage, present = 'submission') =>
			config
				.getActionItems(
					page({
						stage: present,
						selection: {page: 'workflow', stage},
						can: {createVersion: true},
					}),
				)
				.map(({component, props}) => props.action ?? component);

		expect(labels('production', 'production')).toEqual(['navigateToMenu']);
		expect(labels('production')).toEqual([]);
		expect(labels('copyediting', 'copyediting')).toEqual([]);
	});

	test('who only recommends sees the own recommendation, not those of the others', () => {
		const reviewRound = round(1);
		const args = page({
			stage: 'review',
			reviewRounds: [reviewRound],
			reviewRound,
			decisions: [decision('recommendAccept', {isRecommendation: true})],
		});

		expect(names(config.getActionItems(args))).toEqual([
			'WorkflowRecommendOnly',
		]);
		expect(names(config.getSecondaryItems(args))).not.toContain(
			'WorkflowRecommendations',
		);
	});

	test('the last recommendation of every editor counts', () => {
		const recommendation = (id, editor, changes = {}) => ({
			id,
			editor: {id: editor},
			reviewRoundId: 1,
			isRecommendation: true,
			...changes,
		});

		expect(
			lastOfEveryEditor(
				[
					recommendation(3, 1),
					recommendation(1, 1),
					recommendation(2, 2),
					recommendation(4, 1, {reviewRoundId: 2}),
					recommendation(5, 2, {isRecommendation: false}),
				],
				1,
			).map(({id}) => id),
		).toEqual([3, 2]);
	});
});

describe('publishing', () => {
	const controls = (publication, changes) =>
		config
			.getPublicationControlsRight(
				page({
					publication,
					selection: {page: 'publication', tab: 'titleAbstract'},
					...changes,
				}),
			)
			.map(({props}) => props.action || props.href);

	test('follows the state of the version', () => {
		const can = {publish: true};
		const previewUrl = '/preview';

		expect(
			controls({can, previewUrl, status: 'queued'}, {stage: 'submission'}),
		).toEqual(['publicationPublish']);
		expect(
			controls({can, previewUrl, status: 'queued'}, {stage: 'copyediting'}),
		).toEqual([previewUrl, 'publicationPublish']);
		expect(controls({can, previewUrl, status: 'scheduled'})).toEqual([
			previewUrl,
			'publicationUnpublish',
		]);
		expect(controls({can, status: 'published'})).toEqual([
			'publicationUnpublish',
		]);
		expect(
			controls(
				{can, previewUrl, status: 'queued'},
				{stage: 'production', submission: {status: 'declined'}},
			),
		).toEqual([previewUrl]);
	});

	test('is only for those who may', () => {
		expect(controls({can: {publish: false}, status: 'queued'})).toEqual([]);
		expect(
			controls(
				{can: {publish: true}, status: 'queued'},
				{submission: {isDraft: true}},
			),
		).toEqual([]);
	});
});

describe('the status', () => {
	const lines = (args) => {
		const {props} = config
			.getPrimaryItems(args)
			.find(({component}) => component === 'WorkflowStatus');
		return status.getStatus(props).lines;
	};

	test('of a stage before and after the present one', () => {
		const selection = {page: 'workflow', stage: 'copyediting'};

		expect(lines(page({selection}))).toEqual([
			expect.stringContaining('workflow.stageNotStarted'),
		]);
		expect(lines(page({stage: 'production', selection}))).toEqual([
			expect.stringContaining('workflow.submissionInFutureStage'),
		]);
		expect(lines(page({stage: 'copyediting', selection}))).toEqual([]);
	});

	test('names a response of the authors only to those who work on it', () => {
		const of = (can) =>
			lines(
				page({
					stage: 'review',
					reviewRound: round(1, {
						can,
						authorResponse: {submittedAt: '2026-01-01', submittedBy: 'Ann'},
					}),
				}),
			).join();
		const line = 'editor.submission.roundStatus.authorResponseSubmitted';

		expect(of({manageAuthorResponse: true})).toContain(line);
		expect(of({})).not.toContain(line);
	});

	test('of a round of an earlier stage says whether another one followed there', () => {
		const internal = {stage: 'internalReview', isCurrent: false};
		const reviewRounds = [round(1, internal), round(2, internal), round(3)];
		const of = (reviewRound) =>
			lines(
				page({
					stage: 'review',
					stageNames: ['submission', 'internalReview', 'review'],
					reviewRounds,
					reviewRound,
					selection: {page: 'workflow', stage: 'internalReview'},
				}),
			);

		expect(of(reviewRounds[0])).toEqual([
			expect.stringContaining('submissionNextReviewRoundInFutureStage'),
		]);
		expect(of(reviewRounds[1])).toEqual([
			expect.stringContaining('workflow.submissionInFutureStage'),
		]);
	});

	test('of a published submission depends on the stage it was published from', () => {
		const of = (stage, stageBeforeDone) =>
			lines(
				page({
					stage: 'done',
					submission: {status: 'published', stageBeforeDone},
					selection: {page: 'workflow', stage},
				}),
			)[0].replace(/\{.*/, '');

		expect(of('submission', 'production')).toBe(
			'workflow.submissionInFutureStageproduction',
		);
		expect(of('copyediting', 'production')).toBe(
			'workflow.submissionInFutureStageproduction',
		);
		expect(of('review', 'production')).toBe('workflow.stageNotStartedreview');
		expect(of('production', 'production')).toBe(
			'editor.submission.workflowDecision.submission.published',
		);
		expect(of('submission', 'submission')).toBe(
			'editor.submission.workflowDecision.submission.published',
		);
		expect(of('copyediting', 'submission')).toEqual(
			expect.stringContaining('workflow.stageNotStarted'),
		);
	});

	test('of a round says how many reviews there must be', () => {
		const text = (reviews, roundStatus) => {
			const reviewRound = round(1, {reviews, status: roundStatus});
			return lines(
				page({stage: 'review', reviewRounds: [reviewRound], reviewRound}),
			).map((line) => line.replace(/\{.*/, ''));
		};
		const required = expect.stringContaining(
			'dashboard.minimumConfirmedReviewsRequired',
		);

		expect(text({confirmed: 0, required: 0}, 'pendingReviews')).toEqual([
			'Waiting',
		]);
		expect(text({confirmed: 1, required: 2}, 'pendingReviews')).toEqual([
			required,
			'Waiting',
		]);
		expect(text({confirmed: 1, required: 2}, 'reviewsCompleted')).toEqual([
			required,
		]);
		expect(text({confirmed: 2, required: 2}, 'reviewsCompleted')).toEqual([
			required,
			expect.stringContaining(
				'dashboard.minimumReviewsConfirmedDecisionNeeded',
			),
		]);
	});
});
