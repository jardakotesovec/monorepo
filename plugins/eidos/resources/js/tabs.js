/**
 * Shows another part of a page without loading it again. The server sends all parts and links
 * with the address of each, so this works without the script too.
 *
 *     <div data-tabs="section">             the parameter of the address
 *         <a data-tab="metrics" href="?section=metrics">
 *         <section data-panel="metrics">
 *
 * @see components/article/tabs.blade.php
 */
const own = (tabs, selector) =>
	[...tabs.querySelectorAll(selector)].filter(
		(element) => element.closest('[data-tabs]') === tabs,
	);

function show(tabs, name) {
	for (const panel of own(tabs, '[data-panel]')) {
		panel.hidden = panel.dataset.panel !== name;
	}

	for (const link of own(tabs, '[data-tab]')) {
		if (link.dataset.tab === name) {
			link.setAttribute('aria-current', 'true');
		} else {
			link.removeAttribute('aria-current');
		}
	}
}

document.addEventListener('click', (event) => {
	if (
		event.defaultPrevented ||
		event.button ||
		event.metaKey ||
		event.ctrlKey ||
		event.shiftKey ||
		event.altKey
	) {
		return;
	}

	const link = event.target.closest('a[href]');

	if (
		!link ||
		link.target ||
		link.origin !== location.origin ||
		link.pathname !== location.pathname
	) {
		return;
	}

	const tabs =
		link.closest('[data-tabs]') ??
		document.querySelector('[data-tabs="section"]');
	const name =
		link.dataset.tab ?? new URL(link.href).searchParams.get(tabs?.dataset.tabs);
	const panel =
		tabs &&
		own(tabs, '[data-panel]').find(({dataset}) => dataset.panel === name);

	// Another page of comments, for example, has to come from the server.
	if (
		!panel ||
		(!link.dataset.tab && new URL(link.href).searchParams.size > 1)
	) {
		return;
	}

	event.preventDefault();
	show(tabs, name);
	history.pushState(null, '', link.href);
	link.closest('details[data-closes-outside]')?.removeAttribute('open');

	const target = link.hash ? document.getElementById(link.hash.slice(1)) : null;

	if (target) {
		// The key Tab goes on from there, as after any other link to a part of a page.
		target.tabIndex = -1;
		target.focus({preventScroll: true});
		target.scrollIntoView();
	} else if (tabs.dataset.tabs === 'section') {
		// The list of tabs is at the bottom of a phone, far from what it opens.
		const title = panel.querySelector('h2');
		title?.focus({preventScroll: true});

		if (panel.getBoundingClientRect().top < 0) {
			panel.scrollIntoView();
		}
	}
});

window.addEventListener('popstate', () => {
	const query = new URLSearchParams(location.search);

	for (const tabs of document.querySelectorAll('[data-tabs]')) {
		const names = own(tabs, '[data-panel]').map(({dataset}) => dataset.panel);
		const asked = query.get(tabs.dataset.tabs);
		show(tabs, names.includes(asked) ? asked : names[0]);
	}
});

/** A link to one review opens it. */
function openTarget() {
	const target =
		location.hash.length > 1
			? document.getElementById(decodeURIComponent(location.hash.slice(1)))
			: null;

	if (target instanceof HTMLDetailsElement) {
		target.open = true;
	}
}

window.addEventListener('hashchange', openTarget);
openTarget();
