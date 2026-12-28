/**
 * What there is to say about a submission, as `{label, text|html|list}`.
 * Nothing about what is empty, or what the reviewer must not know. Data
 * citations have a table of their own.
 */
export function getSubmissionDetails(submission, {t, localize}) {
	const words = (terms) => (localize(terms) || []).map(({name}) => name);

	return [
		{label: t('common.title'), html: submission.title},
		{label: t('section.section'), text: localize(submission.section)},
		{
			label: t('submission.authors'),
			text: (submission.authors ?? []).join(t('common.commaListSeparator')),
		},
		{label: t('common.abstract'), html: localize(submission.abstract)},
		{
			label: t('submission.dataAvailability'),
			html: localize(submission.dataAvailability),
		},
		{
			label: t('submission.fundingStatement'),
			html: localize(submission.fundingStatement),
		},
		{label: t('common.keywords'), list: words(submission.keywords)},
		{label: t('common.subjects'), list: words(submission.subjects)},
		{label: t('search.discipline'), list: words(submission.disciplines)},
		{
			label: t('submission.supportingAgencies'),
			list: words(submission.supportingAgencies),
		},
	].filter(({text, html, list}) => text || html || list?.length);
}
