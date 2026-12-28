/**
 * The citation styles the body-text editor can write: by the name they have in
 * the CSL style repository, which is also the name of their file in
 * ./csl/styles (see the README there for adding one), and as everybody calls
 * them, which is the same in all languages. Left out are the styles that print
 * a citation as a superscript number (ACS, AMA) and the notes style (Turabian),
 * as the editor stores a citation as plain text and does not place citations in
 * notes.
 */
const CITATION_STYLES = [
	{value: 'ieee', label: 'IEEE'},
	{value: 'associacao-brasileira-de-normas-tecnicas', label: 'ABNT'},
	{value: 'acm-sig-proceedings', label: 'ACM'},
	{value: 'apa', label: 'APA'},
	{value: 'chicago-author-date', label: 'Chicago'},
	{value: 'harvard-cite-them-right', label: 'Harvard'},
	{value: 'modern-language-association', label: 'MLA'},
	{value: 'nlm-citation-sequence', label: 'Vancouver'},
];

export function isCitationStyle(styleId) {
	return CITATION_STYLES.some(({value}) => value === styleId);
}

/**
 * What can be chosen in a journal.
 *
 * @param {string[]} offered - The styles of the journal
 * @param {string|null} current - That of the document. It stays, also if the
 *   journal does not offer it any more, but cannot be chosen again
 */
export function getCitationStyleOptions(offered, current) {
	return CITATION_STYLES.filter(
		({value}) => offered.includes(value) || value === current,
	).map((style) =>
		offered.includes(style.value) ? style : {...style, disabled: true},
	);
}
