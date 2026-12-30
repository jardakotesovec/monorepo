/**
 * `<button data-copy="…">` copies this text, with `data-copy-from="id"` the text of that element.
 * An element with the class "copied" in the button says so. Browsers allow it only on secure pages.
 */
const canCopy = Boolean(navigator.clipboard);

for (const element of document.querySelectorAll('[data-needs-script]')) {
	element.hidden = !canCopy;
}

document.addEventListener('click', async (event) => {
	const button = event.target.closest('[data-copy], [data-copy-from]');

	if (!button || !canCopy) {
		return;
	}

	event.preventDefault();
	const source = document.getElementById(button.dataset.copyFrom);
	await navigator.clipboard.writeText(
		source ? source.innerText.trim() : button.dataset.copy,
	);

	const message = button.querySelector('.copied');

	if (message) {
		message.hidden = false;
		setTimeout(() => {
			message.hidden = true;
		}, 2000);
	}
});
