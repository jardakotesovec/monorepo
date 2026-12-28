/** `<div data-visible-with="userGroups[]">` shows only while one of the checkboxes with this name next to it is ticked. */
for (const element of document.querySelectorAll('[data-visible-with]')) {
	const boxes = [...element.closest('fieldset').querySelectorAll(`[name="${CSS.escape(element.dataset.visibleWith)}"]`)];
	const update = () => {
		element.hidden = !boxes.some((box) => box.checked);
	};

	boxes.forEach((box) => box.addEventListener('change', update));
	update();
}
