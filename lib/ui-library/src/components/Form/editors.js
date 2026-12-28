/** The buttons of the editor for longer texts that readers, authors or reviewers see */
export const TEXT_EDITOR = {
	isMultilingual: true,
	toolbar:
		'bold italic superscript subscript | link | blockquote bullist numlist',
	plugins: ['link', 'lists'],
};

/** For whole pages of text, with images and access to the HTML */
export const FULL_EDITOR = {
	isMultilingual: true,
	size: 'large',
	toolbar: `${TEXT_EDITOR.toolbar} | image | code`,
	plugins: [...TEXT_EDITOR.plugins, 'image', 'code'],
};

/** For what stands on a page of its own: also with headings, and with room to write */
export const PAGE_EDITOR = {
	...FULL_EDITOR,
	toolbar:
		'blocks | bold italic underline superscript subscript | link unlink | blockquote bullist numlist | image | code fullscreen',
	plugins: [...FULL_EDITOR.plugins, 'fullscreen'],
	// The title of the page is heading 1. TinyMCE translates the names.
	init: {block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3'},
};
