const FOCUSABLE = [
	'button',
	'[href]',
	'input',
	'select',
	'textarea',
	'details',
	'[tabindex]:not([tabindex="-1"])',
].map((selector) => `${selector}:not([disabled]):not([aria-hidden])`);

/** @param {Element|null} element - Gives the focus to the first in it that can have it. */
export function focusFirstIn(element) {
	element?.querySelector(FOCUSABLE.join(','))?.focus();
}
