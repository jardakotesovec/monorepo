/** Parts of the form for a new account that belong to a chosen role. */
const isAnyChecked = (group) => group.querySelector('input:checked') !== null;

// The consent to the privacy statement of each journal, press or server that is joined.
for (const roles of document.querySelectorAll('#contextOptinGroup .roles')) {
	const consent = roles.parentElement.querySelector('.context_privacy');
	const update = () =>
		consent?.classList.toggle('context_privacy_visible', isAnyChecked(roles));

	roles.addEventListener('change', update);
	update();
}

const reviewer = document.querySelector('#reviewerOptinGroup');
const interests = document.querySelector('#reviewerInterests');

if (reviewer && interests) {
	const update = () =>
		interests.classList.toggle('is_visible', isAnyChecked(reviewer));

	reviewer.addEventListener('change', update);
	update();
}
