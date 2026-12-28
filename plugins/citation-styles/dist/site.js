/** Shows the page with the citation in a window on the page of the article. */
document.addEventListener('click', async (event) => {
	const link = event.target.closest('[data-opens-citation], dialog [data-loads-citation]');
	const dialog = document.getElementById('citation');

	if (!link || !dialog || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
		return;
	}

	event.preventDefault();

	// Closed and opened again it shows the format that was chosen last.
	if (!dialog.open && dialog.querySelector('[data-citation]')) {
		dialog.showModal();

		return;
	}

	try {
		const response = await fetch(link.href);
		const page = new DOMParser().parseFromString(await response.text(), 'text/html');
		const citation = page.querySelector('[data-citation]');

		if (!response.ok || !citation) {
			throw new Error();
		}

		for (const button of citation.querySelectorAll('[data-needs-script]')) {
			button.hidden = !navigator.clipboard;
		}

		dialog.querySelector('[data-citation-place]').replaceChildren(citation);
	} catch {
		location.assign(link.href);

		return;
	}

	if (dialog.open) {
		// The link that was chosen is new, as all of the content.
		dialog.querySelector('[data-loads-citation][aria-current]')?.focus();
	} else {
		dialog.showModal();
	}
});
