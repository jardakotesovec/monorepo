/** Cuts long texts and shows the button for the rest, see components/reveal. */
for (const element of document.querySelectorAll('.reveal')) {
	const button = element.querySelector(':scope > .reveal-link');
	const height = Number(element.dataset.reveal) * parseFloat(getComputedStyle(element).fontSize);

	if (element.clientHeight <= height + button.offsetHeight) {
		continue;
	}

	element.style.maxHeight = `${height}px`;
	button.hidden = false;
	button.addEventListener('click', () => {
		element.style.maxHeight = '';
		button.hidden = true;
		// The button is gone, so the focus goes to the text.
		element.tabIndex = -1;
		element.focus({preventScroll: true});
	});
}
