import {t} from '@/utils/i18n';
import {loadAll} from '@/utils/loadData.js';
import {afterChange} from '@/pages/workflow/publication/formReactions.js';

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

/**
 * Their values for the API: without an issue none is sent. `publishing` is what the API
 * told before publishing: without issues there was nothing to choose, but it is saved
 * that somebody has looked at it.
 */
export function toIssueRequest(values, publishing) {
	const hasNoIssues = publishing?.issueAssignments.every(
		({value}) => value === 'noIssue',
	);
	const all = hasNoIssues ? {...values, issueAssignment: 'noIssue'} : values;

	return 'issueAssignment' in all &&
		(!all.issueAssignment || all.issueAssignment === 'noIssue')
		? {...all, issueId: null}
		: all;
}
