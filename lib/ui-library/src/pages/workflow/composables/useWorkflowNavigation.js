import {useLocalize} from '@/composables/useLocalize';
import {useSubmission, WorkflowStages} from '@/composables/useSubmission';

const StageColors = {
	submission: 'border-stage-desk-review',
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
 * `workflow_production`, `workflow_review_{roundId}`, `publication_{id}_{tab}`.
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

		if (stage === 'review' && reviewRounds.length) {
			return {
				...item,
				items: reviewRounds.map(({id, round, isCurrent}) => ({
					key: `workflow_review_${id}`,
					label: t('workflow.reviewRoundN', {number: round}),
					colorStripe: isPresent && isCurrent ? StageColors.review : null,
					state: {
						page: 'workflow',
						stage,
						reviewRoundId: id,
						title: titleOf(
							t('manager.workflow'),
							t('submission.stage.externalReviewWithRound', {round}),
						),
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

	/** The parts of a version. Those that belong to the production are not for editors who do not work there. */
	function getPublicationTabs({submission, features, isEditorial}) {
		const isInProduction =
			isEditorial && getStage(submission, 'production').can.viewWorkflow;

		return [
			{tab: 'titleAbstract', label: t('publication.titleAbstract')},
			{tab: 'contributors', label: t('publication.contributors')},
			{tab: 'metadata', label: t('article.metadata')},
			features.citations && {
				tab: 'citations',
				label: t('submission.citations'),
			},
			(features.dataCitations || features.dataAvailability) && {
				tab: 'dataAvailabilityAndCitation',
				label: t('submission.dataAvailabilityAndCitation.data'),
			},
			(features.funders || features.fundingStatement) && {
				tab: 'funding',
				label: t('submission.funding'),
			},
			features.identifiers &&
				isEditorial && {
					tab: 'identifiers',
					label: t('submission.identifiers'),
				},
			isEditorial && {tab: 'jats', label: t('publication.jats')},
			isInProduction && {tab: 'bodyText', label: t('publication.bodyText')},
			(isInProduction || !isEditorial) && {
				tab: 'galleys',
				label: t('submission.layout.galleys'),
			},
			(isInProduction || !isEditorial) && {
				tab: 'media',
				label: t('publication.media'),
			},
			isInProduction && {
				tab: 'license',
				label: t('publication.publicationLicense'),
			},
			isInProduction && {
				tab: 'issue',
				label: t('publication.publicationSettings'),
			},
		].filter(Boolean);
	}

	function getMenuItems(args) {
		const {submission, isEditorial} = args;

		return [
			{
				key: 'workflow',
				label: t('manager.workflow'),
				icon: 'Dashboard',
				items: WorkflowStages.map((stage) => getStageItem(args, stage)),
			},
			submission.can.viewDetails && {
				key: 'publication',
				label: t('submission.publication'),
				icon: 'MySubmissions',
				items: [
					...submission.publications.map(({id, versionName}) => ({
						key: `publication_${id}`,
						label: versionName,
						items: getPublicationTabs(args).map(({tab, label}) => ({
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
			(stage === 'production' && status !== 'queued') ||
			(stage === 'done' && status === 'published');

		if (isOut && submission.can.viewDetails) {
			return `publication_${getLatestPublication(submission).id}_titleAbstract`;
		}
		if (stage === 'review' && reviewRounds.length) {
			return `workflow_review_${reviewRounds.find(({isCurrent}) => isCurrent).id}`;
		}
		return `workflow_${stage === 'done' ? 'production' : stage}`;
	}

	return {getMenuItems, getInitialItemKey};
}
