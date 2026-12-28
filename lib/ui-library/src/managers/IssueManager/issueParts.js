import {t} from '@/utils/i18n';

/** What an issue can be called by, with the property of the API that says whether it is. */
const PARTS = {
	volume: 'showVolume',
	number: 'showNumber',
	year: 'showYear',
	title: 'showTitle',
};

export const getPartOptions = () => [
	{value: 'volume', label: t('issue.volume')},
	{value: 'number', label: t('issue.number')},
	{value: 'year', label: t('issue.year')},
	{value: 'title', label: t('issue.title')},
];

/** The parts that are in the name of an issue. Few issues have a title, so a new one does not ask for it. */
export function getShownParts(issue) {
	return issue
		? Object.keys(PARTS).filter((part) => issue[PARTS[part]])
		: ['volume', 'number', 'year'];
}

/** The values of the form with the properties of the API in place of `shownParts` */
export function toIssue({shownParts, ...values}) {
	return {
		...values,
		...Object.fromEntries(
			Object.entries(PARTS).map(([part, property]) => [
				property,
				shownParts.includes(part),
			]),
		),
	};
}

/** The issue as the form has it, with the ticked parts */
export function toFormValues(issue) {
	return {...issue, shownParts: getShownParts(issue)};
}

/** The API complains about the first part when none is shown. In the form this is about all of them. */
export function toFormProblem(problem) {
	if (!problem?.errors?.showVolume) {
		return problem;
	}
	const {showVolume, ...errors} = problem.errors;

	return {...problem, errors: {...errors, shownParts: showVolume}};
}
