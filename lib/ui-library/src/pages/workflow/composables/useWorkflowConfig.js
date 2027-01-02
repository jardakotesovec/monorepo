import {app} from '@/app/app.js';
import {useLocalize} from '@/composables/useLocalize';
import {useSubmission} from '@/composables/useSubmission';
import {getRevisionsOf} from '@/managers/FileManager/fileLists.js';
import {isReviewStage, isStageBefore} from '@/utils/stages';
import {getPublicationComponents} from '../publication/publicationTabs.js';

/** Where these can be taken they are in the header: they are not about one stage. */
const DecisionsInHeader = ['returnToWorkflow', 'returnToDone'];

/** Two decisions behind one button, which asks which of them it is. */
export const RevisionDecisions = [
	['requestRevisions', 'requestResubmission'],
	['recommendRevisions', 'recommendResubmission'],
];

/** The lists of files of each review, see fileLists.js */
const ReviewFiles = {
	internalReview: {
		revisions: 'INTERNAL_REVIEW_REVISIONS',
		filesForReview: 'INTERNAL_REVIEW_FILES',
	},
	review: {
		revisions: 'WORKFLOW_REVIEW_REVISIONS',
		filesForReview: 'EDITOR_REVIEW_FILES',
	},
};

const RoundStatusesOfRevisions = [
	'revisionsRequested',
	'resubmissionRequested',
	'revisionsSubmitted',
	'resubmissionSubmitted',
];

const item = (component, props = {}, key) => ({component, props, key});

const button = (props) => item('WorkflowActionButton', props);

/**
 * What is on the workflow page, as lists of `{component, props, key}`. The
 * names of the components are in workflowComponents.js, or those a plugin
 * registered. An item with another `key` is made anew instead of getting other
 * props.
 *
 * All functions get the same:
 * - `submission`: from `submissions/{id}`
 * - `reviewRounds`, `decisions`: from `reviewRounds` and `possibleDecisions` of it
 * - `isEditorial`: false for authors, who see less of it
 * - `features`: what the journal uses, from the session store
 * - `selection`: the `state` of the open entry of the menu, see useWorkflowNavigation.js
 * - `reviewRound`: the open entry of `reviewRounds`, or null
 * - `publication`: the open version from `submissions/{id}/publications/{id}`, or null
 */
export function useWorkflowConfig() {
	const {t} = useLocalize();
	const {getStage, hasNotSubmissionStartedStage, getLatestPublication} =
		useSubmission();

	function isStageOpen({submission, selection}) {
		return (
			selection.page === 'workflow' &&
			getStage(submission, selection.stage).can.view
		);
	}

	/** The boxes about the work itself are there only for a stage that was reached. */
	function isStageStarted(args) {
		return (
			isStageOpen(args) &&
			!hasNotSubmissionStartedStage(args.submission, args.selection.stage)
		);
	}

	function getHeaderItems({submission, features, isEditorial, decisions}) {
		const library = button({
			label: t('editor.submissionLibrary'),
			action: 'libraryOpen',
		});
		if (!isEditorial) {
			return [library];
		}

		const current = submission.publications.find(
			({id}) => id === submission.currentPublication?.id,
		);
		const isPublished = submission.status === 'published';
		// Also of what is online already, when the submission is back in the workflow.
		const previewUrl =
			!isPublished &&
			['copyediting', 'production'].includes(submission.stage) &&
			(current?.previewUrl ?? current?.url);

		return [
			features.publicationFee &&
				submission.can.managePublicationFee &&
				item('PublicationFee', {submission}),
			isPublished &&
				current?.url &&
				button({label: t('common.view'), href: current.url}),
			previewUrl && button({label: t('common.preview'), href: previewUrl}),
			submission.can.viewActivityLog &&
				button({label: t('editor.activityLog'), action: 'activityLogOpen'}),
			library,
			...decisions
				.filter(({type}) => DecisionsInHeader.includes(type))
				.map((decision) =>
					button({
						label: decision.label,
						action: 'decisionConfirm',
						actionArgs: {decision},
					}),
				),
		].filter(Boolean);
	}

	function getStagePrimaryItems({
		submission,
		isEditorial,
		selection: {stage},
		reviewRound,
	}) {
		const props = {submission, stage, reviewRound};
		const files = (namespace) =>
			item('FileManager', {...props, namespace}, namespace);
		const discussions = item('DiscussionManager', props);

		switch (stage) {
			case 'submission':
				return [files('SUBMISSION_FILES'), discussions];
			case 'internalReview':
			case 'review':
				if (!isEditorial) {
					return [
						item('WorkflowLetters', {submission}),
						item('ReleasedReviewManager', props),
						files(ReviewFiles[stage].revisions),
						(reviewRound?.authorResponse.submittedAt ||
							reviewRound?.can.submitAuthorResponse) &&
							item('AuthorResponseManager', props),
						discussions,
					].filter(Boolean);
				}
				return [
					files(ReviewFiles[stage].revisions),
					files(ReviewFiles[stage].filesForReview),
					...(reviewRound?.reviews
						? [
								item('ReviewerManager', props),
								item('AuthorResponseRequestManager', props),
							]
						: []),
					discussions,
				];
			case 'copyediting':
				return isEditorial
					? [files('FINAL_DRAFT_FILES'), discussions, files('COPYEDITED_FILES')]
					: [discussions, files('COPYEDITED_FILES')];
			case 'production':
				return isEditorial && app.hasWorkflowFiles
					? [files('PRODUCTION_READY_FILES'), discussions]
					: [discussions];
			default:
				return [];
		}
	}

	function getPublicationPrimaryItems(args) {
		const {submission, publication, selection} = args;
		// Another version is another form, not the same one with other props.
		return getPublicationComponents(selection.tab, args).map((component) =>
			item(component, {submission, publication}, publication.id),
		);
	}

	function getPrimaryItems(args) {
		const {submission, publication, selection, isEditorial} = args;
		const {reviewRound, reviewRounds} = args;

		if (selection.page === 'publication') {
			return publication
				? [
						publication.status === 'published' &&
							item('WorkflowBanner', {
								text: publication.can.update
									? t('publication.editorEditWarning')
									: t('publication.editDisabled'),
							}),
						...getPublicationPrimaryItems(args),
					].filter(Boolean)
				: [];
		}

		if (!isStageOpen(args)) {
			return [
				item('WorkflowMessage', {
					text: t('user.authorization.accessibleWorkflowStage'),
				}),
			];
		}

		const {stage} = selection;
		return [
			item('WorkflowLanguage', {submission}),
			item('WorkflowStatus', {
				submission,
				stage,
				reviewRound,
				isLastRound:
					reviewRound?.id ===
					reviewRounds.findLast((round) => round.stage === stage)?.id,
				isEditorial,
			}),
			...(submission.stage === stage ? submission.notices : []).map(
				({code, text}) => item('WorkflowMessage', {text}, code),
			),
			...(isStageStarted(args) ? getStagePrimaryItems(args) : []),
		];
	}

	function getSecondaryItems(args) {
		const {submission, isEditorial, features, selection, reviewRound} = args;
		const {stage} = selection;
		const props = {submission, stage, reviewRound};
		if (!isEditorial) {
			// What they have suggested stays theirs to see. They do not learn who reviews.
			return features.reviewerSuggestions && stage === 'submission'
				? [item('ReviewerSuggestionManager', props)]
				: [];
		}
		if (!isStageOpen(args)) {
			return [];
		}

		const hasSuggestions =
			features.reviewerSuggestions &&
			(stage === 'submission' || (isReviewStage(stage) && reviewRound));

		return [
			reviewRound &&
				!isRecommending(args) &&
				item('WorkflowRecommendations', {submission, reviewRound}),
			item('ParticipantManager', props),
			hasSuggestions && item('ReviewerSuggestionManager', props),
		].filter(Boolean);
	}

	/** Is this where the editor makes a recommendation, instead of deciding? */
	function isRecommending(args) {
		return (
			isAtWork(args) &&
			args.decisions.some(({isRecommendation}) => isRecommendation)
		);
	}

	/** Decisions are about the present stage, and in the review about the present round. */
	function isAtWork({submission, selection, reviewRound}) {
		return (
			selection.stage === submission.stage &&
			(!reviewRound || reviewRound.isCurrent)
		);
	}

	function getActionItems(args) {
		const {submission, isEditorial, selection, reviewRound} = args;
		if (!isStageStarted(args)) {
			return [];
		}

		const {stage} = selection;
		if (!isEditorial) {
			return reviewRound?.isCurrent &&
				RoundStatusesOfRevisions.includes(reviewRound.status)
				? [
						button({
							label: t('workflow.uploadRevisions'),
							action: 'fileUpload',
							actionArgs: {fileStage: getRevisionsOf(stage)},
						}),
					]
				: [];
		}

		const latest = getLatestPublication(submission);
		const canSchedule =
			app.publishingStages.includes(stage) &&
			submission.can.createVersion &&
			submission.status !== 'declined' &&
			latest.status !== 'published';

		return [
			canSchedule &&
				button({
					label: t('editor.submission.schedulePublication'),
					isPrimary: true,
					action: 'navigateToMenu',
					actionArgs: `publication_${latest.id}_titleAbstract`,
				}),
			...(isAtWork(args) ? getDecisionItems(args) : []),
			isAtWork(args) &&
				submission.status === 'declined' &&
				submission.can.delete &&
				button({
					label: t('common.delete'),
					isWarnable: true,
					action: 'submissionDelete',
				}),
		].filter(Boolean);
	}

	function getDecisionItems(args) {
		const {submission, decisions, reviewRound} = args;
		if (isRecommending(args)) {
			return [
				item('WorkflowRecommendOnly', {submission, decisions, reviewRound}),
			];
		}
		return groupDecisions(
			decisions.filter(({type}) => !DecisionsInHeader.includes(type)),
		).map((group) =>
			item('WorkflowDecisionButton', {decisions: group}, group[0].type),
		);
	}

	function getPublicationControlsLeft({submission, publication, isEditorial}) {
		if (!publication) {
			return [];
		}
		return [
			isEditorial &&
				item('WorkflowLanguage', {
					submission,
					// Later versions and readers rely on it.
					canChange:
						submission.can.changeLanguage &&
						submission.publications.length === 1 &&
						!['scheduled', 'published'].includes(publication.status),
				}),
			item('WorkflowVersionStatus', {submission, publication}),
		].filter(Boolean);
	}

	function getPublicationControlsRight({submission, publication, isEditorial}) {
		// A draft has to be submitted by its author first.
		if (!isEditorial || submission.isDraft || !publication?.can.publish) {
			return [];
		}

		const {status, previewUrl} = publication;
		const hasLeftReview = isStageBefore('review', submission.stage);

		return [
			previewUrl &&
				(status === 'scheduled' || hasLeftReview) &&
				button({
					label: t('common.preview'),
					isSecondary: true,
					href: previewUrl,
				}),
			!['scheduled', 'published'].includes(status) &&
				submission.status !== 'declined' &&
				button({
					label:
						submission.status === 'published'
							? t('publication.publish')
							: t('editor.submission.schedulePublication'),
					isSecondary: true,
					action: 'publicationPublish',
				}),
			['scheduled', 'published'].includes(status) &&
				button({
					label:
						status === 'scheduled'
							? t('publication.unschedule')
							: t('publication.unpublish'),
					isWarnable: true,
					action: 'publicationUnpublish',
				}),
		].filter(Boolean);
	}

	return {
		getHeaderItems,
		getPrimaryItems,
		getSecondaryItems,
		getActionItems,
		getPublicationControlsLeft,
		getPublicationControlsRight,
	};
}

/** The decisions of one button each: a list of lists, mostly of one. */
export function groupDecisions(decisions) {
	const groups = [];
	for (const decision of decisions) {
		const pair = RevisionDecisions.find((types) =>
			types.includes(decision.like),
		);
		const group = pair && groups.find(([first]) => pair.includes(first.like));
		if (group) {
			group.push(decision);
		} else {
			groups.push([decision]);
		}
	}
	return groups;
}
