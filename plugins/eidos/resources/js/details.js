/** Menus and dropdowns are <details>. These also close with Escape and with a click next to them. */
const open = () => document.querySelectorAll('details[data-closes-outside][open]');

document.addEventListener('click', (event) => {
	for (const details of open()) {
		if (!details.contains(event.target)) {
			details.open = false;
		}
	}
});

document.addEventListener('keydown', (event) => {
	if (event.key !== 'Escape') {
		return;
	}

	for (const details of open()) {
		const hadFocus = details.contains(document.activeElement);
		details.open = false;

		if (hadFocus) {
			details.querySelector('summary').focus();
		}
	}
});

document.addEventListener('focusin', (event) => {
	for (const details of open()) {
		if (!details.contains(event.target)) {
			details.open = false;
		}
	}
});
