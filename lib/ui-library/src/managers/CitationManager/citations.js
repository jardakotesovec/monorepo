/** What can be opened of a reference */
export function getCitationLinks({doi, url, arxiv, handle}) {
	return [
		doi && {label: doi, url: `https://doi.org/${doi}`},
		url && {label: url, url},
		arxiv && {label: arxiv, url: `https://arxiv.org/abs/${arxiv}`},
		handle && {label: handle, url: `https://hdl.handle.net/${handle}`},
	].filter(Boolean);
}

/** Those that have all the words in what can be seen of them */
export function findCitations(citations, phrase) {
	const words = phrase.toLowerCase().split(/\s+/).filter(Boolean);

	return citations.filter((citation) => {
		const text = getTexts(citation).join('\n').toLowerCase();
		return words.every((word) => text.includes(word));
	});
}

function getTexts(citation) {
	const names = [
		'rawCitation',
		'title',
		'sourceName',
		'urn',
		'publicationDate',
	];
	const numbers = ['volume', 'issue', 'firstPage', 'lastPage'];
	return [
		...[...names, ...numbers].map((name) => citation[name]),
		...getCitationLinks(citation).map(({label}) => label),
		...(citation.authors ?? []).flatMap(({givenName, familyName, orcid}) => [
			givenName,
			familyName,
			orcid,
		]),
	].filter(Boolean);
}

const waitingStates = ['queued', 'crossref', 'openAlex', 'orcid'];

/**
 * How far looking them up in other services has come. Null if it was never
 * started, as in a journal that does not do it.
 */
export function getLookupProgress(citations) {
	const count = (states) =>
		citations.filter(({processingStatus}) => states.includes(processingStatus))
			.length;
	const [waiting, processed, failed] = [
		count(waitingStates),
		count(['processed']),
		count(['failed']),
	];
	const total = waiting + processed + failed;

	return total ? {total, processed, failed, isFinished: !waiting} : null;
}

export const citationTypes = [
	'book',
	'bookChapter',
	'bookPart',
	'bookSection',
	'bookSeries',
	'bookSet',
	'bookTrack',
	'component',
	'database',
	'dataset',
	'dissertation',
	'editedBook',
	'editorial',
	'erratum',
	'grant',
	'journal',
	'journalArticle',
	'journalIssue',
	'journalVolume',
	'letter',
	'libguides',
	'monograph',
	'other',
	'paratext',
	'peerReview',
	'postedContent',
	'preprint',
	'proceedings',
	'proceedingsArticle',
	'proceedingsSeries',
	'referenceBook',
	'referenceEntry',
	'report',
	'reportComponent',
	'reportSeries',
	'retraction',
	'review',
	'standard',
	'supplementaryMaterials',
];

export const citationSourceTypes = [
	'bookSeries',
	'conference',
	'ebookPlatform',
	'journal',
	'metadata',
	'other',
	'repository',
];

/** These come from the vocabularies of Crossref and OpenAlex, and are shown as they are: "Journal Article". */
export function toTypeOptions(types) {
	return types.map((type) => ({
		value: type,
		label: type
			.replace(/([A-Z])/g, ' $1')
			.replace(/^./, (letter) => letter.toUpperCase()),
	}));
}
