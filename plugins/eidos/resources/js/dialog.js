/** `<button data-opens="id">` opens the dialog with this id, see components/dialog. */
document.addEventListener('click', (event) => {
	const opener = event.target.closest('[data-opens]');

	if (opener) {
		document.getElementById(opener.dataset.opens).showModal();
	} else if (event.target instanceof HTMLDialogElement) {
		// The area around the window belongs to the dialog element itself.
		event.target.close();
	}
});
