import {formatShortDate} from '@/utils/dateUtils';
import {t} from '@/utils/i18n';
import {loadAll, loadData} from '@/utils/loadData.js';
import {afterChange} from './formReactions.js';

/** What can be chosen, and whether the issue has to be published for it */
function getIssueAssignments() {
	return [
		{value: 'noIssue', label: t('publication.assignToIssue.noIssue')},
		{
			value: 'beforeIssue',
			label: t('publication.assignToIssue.futureIssuePublish'),
			needsPublishedIssue: false,
		},
		{
			value: 'withIssue',
			label: t('publication.assignToIssue.futureIssueSchedule'),
			needsPublishedIssue: false,
		},
		{
			value: 'publishedIssue',
			label: t('publication.assignToIssue.currentBackIssue'),
			needsPublishedIssue: true,
		},
	];
}

/**
 * Which issue a version belongs to, and whether it waits for it. The fields
 * are not there in a journal that has no issues.
 *
 * @param {Object} form The functions of useForm()
 * @param {Object} publication
 * @param {Object} [options] For both fields, e.g. `groupId`
 */
export async function addIssueFields(form, publication, options = {}) {
	const [published, unpublished] = await Promise.all(
		[true, false].map((isPublished) =>
			loadAll('issues', {isPublished: isPublished ? 1 : 0}),
		),
	);
	const issues = {true: published ?? [], false: unpublished ?? []};
	if (!issues.true.length && !issues.false.length) {
		return;
	}

	const assignments = getIssueAssignments().filter(
		({needsPublishedIssue}) =>
			needsPublishedIssue === undefined || issues[needsPublishedIssue].length,
	);
	// Most articles go into an issue that readers can see.
	const assignment =
		publication.issueAssignment ??
		(publication.can.update && issues.true.length ? 'publishedIssue' : null);

	function getOptions(assignment) {
		const isPublished = assignments.find(
			({value}) => value === assignment,
		)?.needsPublishedIssue;
		return (issues[isPublished] ?? []).map(({id, identification}) => ({
			value: id,
			label: identification,
		}));
	}

	form.addFieldOptions('issueAssignment', 'radio', {
		label: t('publication.assignToIssue.assignmentType'),
		description: t('publication.assignToIssue.description'),
		options: assignments,
		value: assignment,
		...options,
	});
	form.addFieldSelect('issueId', {
		label: t('issue.issue'),
		description: t('publication.assignToIssue.issueDescription'),
		options: getOptions(assignment),
		size: 'large',
		isRequired: true,
		value: publication.issueId,
		showWhen: [
			'issueAssignment',
			['beforeIssue', 'withIssue', 'publishedIssue'],
		],
		...options,
	});

	// The issues to choose from follow the assignment.
	afterChange(form, () => {
		const issueField = form.getField('issueId');
		const issueOptions = getOptions(form.getValue('issueAssignment'));
		if (
			issueOptions.map(({value}) => value).join() !==
			issueField.options.map(({value}) => value).join()
		) {
			issueField.options = issueOptions;
			if (!issueOptions.some(({value}) => value === issueField.value)) {
				issueField.value = null;
			}
		}
	});
}

/** For `toRequest` of the form: without an issue none is sent. */
export function toIssueRequest(values) {
	return values.issueAssignment && values.issueAssignment !== 'noIssue'
		? values
		: 'issueAssignment' in values
			? {...values, issueId: null}
			: values;
}

/**
 * The review rounds a version follows from. One that belongs to another version
 * cannot be chosen. There are none for somebody who may not see the reviews.
 */
export async function addReviewRoundsField(
	form,
	submission,
	publication,
	options = {},
) {
	if (!submission.reviewRound) {
		return;
	}
	const rounds =
		(await loadData(`submissions/${publication.submissionId}/reviewRounds`)) ??
		[];
	if (!rounds.length) {
		return;
	}
	form.addFieldMultiSelect('reviewRoundIds', {
		label: t('publication.reviewRound.field.label'),
		description: t('publication.reviewRound.field.description'),
		placeholder: t('publication.reviewRound.field.placeholder'),
		options: rounds.map(({id, round, openedAt, publicationId}) => ({
			value: id,
			label: openedAt
				? t('publication.reviewRound.option', {
						round,
						date: formatShortDate(openedAt),
					})
				: t('publication.reviewRound.optionNoDate', {round}),
			disabled: !!publicationId && publicationId !== publication.id,
		})),
		value: publication.reviewRoundIds,
		...options,
	});
}
