const files = import.meta.glob(
	'../../../../styles/fonts/noto-sans-{regular,italic,700,700italic}.woff2',
	{query: '?url', import: 'default', eager: true},
);

/**
 * The font of the interface for the text inside the editor. That is a document
 * of its own, so it needs full addresses and does not get the fonts of the page.
 */
export const editorFonts = Object.entries(files)
	.map(([file, url]) => {
		const style = file.includes('italic') ? 'italic' : 'normal';
		const weight = file.includes('700') ? 700 : 400;
		const address = new URL(url, document.baseURI).href;
		return `@font-face {font-family: 'Noto Sans'; font-style: ${style}; font-weight: ${weight}; font-display: swap; src: url('${address}') format('woff2');}`;
	})
	.join('\n');
