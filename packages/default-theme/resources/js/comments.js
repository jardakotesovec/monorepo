/** The comments of readers: versions that open, menus, and forms that do not load the page again. */

const openVersion = (trigger) => {
	const version = trigger.closest('.PkpAccordionItem');
	const isOpen = version.dataset.state === 'open';

	for (const item of version.parentElement.children) {
		const opens = item === version && !isOpen;
		const state = opens ? 'open' : 'closed';

		item.dataset.state = state;
		item.querySelector('.PkpAccordionHeader').dataset.state = state;
		item
			.querySelector('.PkpAccordionHeader__trigger')
			.setAttribute('aria-expanded', String(opens));
		item.querySelector('.PkpAccordionContent').hidden = !opens;
	}
};

const openMenu = (menu, opens) => {
	menu
		.querySelector('.PkpDropdownMenu__trigger')
		.setAttribute('aria-expanded', String(opens));
	menu.querySelector('.PkpDropdownMenu__items').hidden = !opens;
};

const closeMenus = () => {
	for (const items of document.querySelectorAll(
		'.PkpDropdownMenu__items:not([hidden])',
	)) {
		openMenu(items.parentElement, false);
	}
};

/** The button to send a comment waits until there is one. */
const watchText = () => {
	const text = document.getElementById('new-comment');
	const button = text?.form.querySelector('button');
	const update = () => (button.disabled = !text.value.trim());

	text?.addEventListener('input', update);
	text && update();
};

/** Shows the comments of the page that the answer brings, with the same version open as before. */
const load = async (...request) => {
	const answer = await fetch(...request);

	if (!answer.ok) {
		throw new Error(`The comments answer ${answer.status}`);
	}

	const page = new DOMParser().parseFromString(
		await answer.text(),
		'text/html',
	);
	const opened = document.querySelector(
		'.PkpComments__version[data-state="open"] .PkpAccordionHeader__trigger',
	)?.id;

	for (const part of ['.PkpComments', '.PkpScrollToComments']) {
		document.querySelector(part)?.replaceWith(page.querySelector(part) ?? '');
	}

	const trigger = document.getElementById(opened);

	if (trigger?.getAttribute('aria-expanded') === 'false') {
		openVersion(trigger);
	}
	watchText();
};

// Before the listener that opens a window: it gives the focus back to what had it, and an entry of a closed menu cannot get it.
document.addEventListener(
	'click',
	(event) => {
		const entry = event.target.closest('.PkpDropdownMenu__item');

		if (entry) {
			closeMenus();
			entry
				.closest('.PkpDropdownMenu')
				.querySelector('.PkpDropdownMenu__trigger')
				.focus();
		}
	},
	true,
);

document.addEventListener('click', (event) => {
	const version = event.target.closest('.PkpAccordionHeader__trigger');
	const more = event.target.closest('.PkpCommentsShowMore');
	const trigger = event.target.closest('.PkpDropdownMenu__trigger');
	const menu = trigger?.closest('.PkpDropdownMenu');
	const opens = trigger?.getAttribute('aria-expanded') === 'false';

	closeMenus();

	if (version) {
		openVersion(version);
	} else if (more) {
		event.preventDefault();
		load(more.href).catch(() => location.assign(more.href));
	} else if (opens) {
		openMenu(menu, true);
		menu.querySelector('.PkpDropdownMenu__items').focus();
	}
});

document.addEventListener('keydown', (event) => {
	const menu = event.target.closest('.PkpDropdownMenu');
	const step = {ArrowDown: 1, ArrowUp: -1}[event.key];

	if (!menu || !(step || event.key === 'Escape' || event.key === 'Tab')) {
		return;
	}

	if (step) {
		const entries = [...menu.querySelectorAll('.PkpDropdownMenu__item')];
		const next = entries.indexOf(event.target) + step;

		event.preventDefault();
		openMenu(menu, true);
		entries[Math.min(Math.max(next, 0), entries.length - 1)].focus();
	} else {
		event.key === 'Escape' &&
			menu.querySelector('.PkpDropdownMenu__trigger').focus();
		openMenu(menu, false);
	}
});

document.addEventListener('submit', (event) => {
	const form = event.target;

	if (!form.closest('.PkpComments') || form.method === 'dialog') {
		return;
	}

	event.preventDefault();
	event.submitter.disabled = true;
	// The usual way tells what is wrong, e.g. that one has to sign in again.
	load(form.action, {method: 'POST', body: new FormData(form)}).catch(() =>
		form.submit(),
	);
});

watchText();
