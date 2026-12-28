/** For text that people wrote and that goes into a message with HTML */
export function escapeHtml(text) {
	return String(text ?? '')
		.replaceAll('&', '&amp;')
		.replaceAll('<', '&lt;')
		.replaceAll('>', '&gt;');
}

/** For HTML that is shown where only text can be, such as a label for screen readers */
export function stripHtml(html) {
	return new DOMParser().parseFromString(html ?? '', 'text/html').body
		.textContent;
}

/** Did somebody write anything? An editor leaves tags in a field that was emptied. */
export function hasText(html) {
	return stripHtml(html).trim() !== '';
}
