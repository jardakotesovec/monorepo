import {useLocalize} from '@/composables/useLocalize';
import {useSubmission} from '@/composables/useSubmission';
import {getStageNames, isReviewStage} from '@/utils/stages';
import {getPublicationTabs} from '../publication/publicationTabs.js';

const StageColors = {
	submission: 'border-stage-desk-review',
	internalReview: 'border-stage-in-review',
	review: 'border-stage-in-review',
	copyediting: 'border-stage-copyediting',
	production: 'border-stage-production',
};

/**
 * The menu of the workflow page. An entry that shows something has a `state`:
 *
 * - `page`: `workflow` or `publication`
 * - `stage`, and in the review `reviewRoundId`
 * - `publicationId` and `tab`
 * - `title`: the heading of the page
 *
 * Its `key` is in the address, also in those of emails:
 * `workflow_production`, `workflow_{stage}_{roundId}`, `publication_{id}_{tab}`.
 * An entry with an `action` runs that instead, see submissionActions.js.
 */
export function useWorkflowNavigation() {
	const {t} = useLocalize();
	const {getStage, getLatestPublication} = useSubmission();

	const titleOf = (group, label) =>
		`${t('semicolon', {label: group})} ${label}`;

	function getStageItem({submission, reviewRounds}, stage) {
		const label = getStage(submission, stage).label;
		const isPresent = submission.stage === stage;
		const item = {
			key: `workflow_${stage}`,
			label,
			colorStripe: isPresent ? StageColors[stage] : null,
		};

		// Each review counts its own rounds.
		const rounds = reviewRounds.filter((round) => round.stage === stage);
		if (rounds.length) {
			return {
				...item,
				items: rounds.map(({id, round, label, isCurrent}) => ({
					key: `workflow_${stage}_${id}`,
					label: t('workflow.reviewRoundN', {number: round}),
					colorStripe: isPresent && isCurrent ? StageColors[stage] : null,
					state: {
						page: 'workflow',
						stage,
						reviewRoundId: id,
						title: titleOf(t('manager.workflow'), label),
					},
				})),
			};
		}

		return {
			...item,
			state: {
				page: 'workflow',
				stage,
				title: titleOf(t('manager.workflow'), label),
			},
		};
	}

	function getMenuItems(args) {
		const {submission, isEditorial} = args;
		const tabs = getPublicationTabs({
			...args,
			isInProduction:
				isEditorial && getStage(submission, 'production').can.viewWorkflow,
		});

		return [
			{
				key: 'workflow',
				label: t('manager.workflow'),
				icon: 'Dashboard',
				items: getStageNames().map((stage) => getStageItem(args, stage)),
			},
			submission.can.viewDetails && {
				key: 'publication',
				label: t('submission.publication'),
				icon: 'MySubmissions',
				items: [
					...submission.publications.map(({id, versionName}) => ({
						key: `publication_${id}`,
						label: versionName,
						items: tabs.map(({tab, label}) => ({
							key: `publication_${id}_${tab}`,
							label,
							state: {
								page: 'publication',
								publicationId: id,
								tab,
								title: titleOf(t('submission.publication'), label),
							},
						})),
					})),
					isEditorial &&
						submission.can.createVersion && {
							key: 'publication_create_new_version',
							label: t('publication.createVersion'),
							action: 'versionCreate',
						},
				].filter(Boolean),
			},
		].filter(Boolean);
	}

	/** What a submission shows when it is opened: the place where the work is. */
	function getInitialItemKey({submission, reviewRounds}) {
		const {stage, status} = submission;
		const isOut =
			(stage === 'production' && ['scheduled', 'published'].includes(status)) ||
			(stage === 'done' && status === 'published');

		if (isOut && submission.can.viewDetails) {
			return `publication_${getLatestPublication(submission).id}_titleAbstract`;
		}
		if (isReviewStage(stage) && reviewRounds.length) {
			return `workflow_${stage}_${reviewRounds.find(({isCurrent}) => isCurrent).id}`;
		}
		return `workflow_${stage === 'done' ? 'production' : stage}`;
	}

	return {getMenuItems, getInitialItemKey};
}
