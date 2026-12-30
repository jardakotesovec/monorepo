/** Opens the list of citation styles, and shows the citation in the one that is chosen. */
const citation = document.getElementById('citationOutput');
const list = document.getElementById('cslCitationFormats');
const button = document.querySelector('.citation_formats_button');

const open = (opens) => {
	button.setAttribute('aria-expanded', String(opens));
	list.setAttribute('aria-hidden', String(!opens));
};

button.addEventListener('click', () =>
	open(button.getAttribute('aria-expanded') === 'false'),
);

list.addEventListener('click', async (event) => {
	const link = event.target.closest('a');

	if (!link) {
		return;
	}
	open(false);

	if (!link.dataset.jsonHref) {
		return;
	}
	event.preventDefault();
	citation.classList.remove('fade-in');
	citation.style.opacity = '0.5';

	try {
		const answer = await fetch(link.dataset.jsonHref);

		if (answer.ok) {
			citation.innerHTML = (await answer.json()).content;
			citation.classList.add('fade-in');
		}
	} catch {
		// The citation that is there stays.
	} finally {
		citation.style.opacity = '1';
	}
});
