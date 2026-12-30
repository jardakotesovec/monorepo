/** The menus in the header: submenus that open on a click where there is room for them, and the button of narrow windows. */
const wide = matchMedia('(min-width: 993px)');
const items = [
	...document.querySelectorAll('#navigationPrimary li, #navigationUser li'),
].filter((item) => item.querySelector(':scope > ul'));

/** The link stays in the item, so that it is there again in a narrow window. */
const addToggle = (item, index) => {
	const link = item.querySelector(':scope > a');
	const menu = item.querySelector(':scope > ul');
	const toggle = document.createElement('button');

	toggle.type = 'button';
	toggle.id = `pkpDropdown${index}`;
	toggle.dataset.toggle = 'dropdown';
	toggle.setAttribute('aria-haspopup', 'true');
	toggle.setAttribute('aria-expanded', 'false');
	toggle.append(...link.cloneNode(true).childNodes);

	link.replaceWith(toggle);
	menu.classList.add('dropdown-menu');
	menu.setAttribute('aria-labelledby', toggle.id);

	const isOpen = () => menu.classList.contains('show');
	const open = (value) => {
		menu.classList.toggle('show', value);
		toggle.setAttribute('aria-expanded', String(value));
	};
	const close = () => open(false);
	const stop = new AbortController();
	const on = (target, event, listener) =>
		target.addEventListener(event, listener, {signal: stop.signal});

	on(toggle, 'click', () => open(!isOpen()));
	on(document, 'click', (event) => item.contains(event.target) || close());
	on(
		item,
		'focusout',
		(event) => item.contains(event.relatedTarget) || close(),
	);
	on(item, 'keydown', (event) => {
		if (event.key === 'Escape' && isOpen()) {
			close();
			toggle.focus();
		}
		if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
			event.preventDefault();
			open(true);
		}
	});
	// The stylesheet shows a menu while the pointer is over it.
	on(item, 'mouseenter', () => toggle.setAttribute('aria-expanded', 'true'));
	on(item, 'mouseleave', () =>
		toggle.setAttribute('aria-expanded', String(isOpen())),
	);

	return () => {
		stop.abort();
		close();
		toggle.replaceWith(link);
		menu.classList.remove('dropdown-menu');
		menu.removeAttribute('aria-labelledby');
	};
};

let removers = [];
const update = () => {
	removers.forEach((remove) => remove());
	removers = wide.matches ? items.map(addToggle) : [];
};

wide.addEventListener('change', update);
update();

const button = document.querySelector('.pkp_site_nav_toggle');
const menu = document.querySelector('.pkp_site_nav_menu');

button?.addEventListener('click', () => {
	const isOpen = menu.classList.toggle('pkp_site_nav_menu--isOpen');

	button.classList.toggle('pkp_site_nav_toggle--transform', isOpen);
	button.setAttribute('aria-expanded', String(isOpen));
});
