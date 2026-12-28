/**
 * Parts of a page that a script takes over: `<x-island name="comments" :props="[…]">`.
 *
 * An island is a function that gets the element and the props. It starts when the
 * element is about to be seen, so that nobody loads what they do not look at.
 *
 *     pkp.islands.add('map', (element, props) => …)
 *     pkp.islands.add('comments', pkp.islands.vue(() => import('./Comments.vue')))
 */

const islands = new Map();

function start(element) {
	const run = islands.get(element.dataset.island);

	if (!run || element.dataset.started !== undefined) {
		return;
	}

	element.dataset.started = '';
	run(element, JSON.parse(element.dataset.props ?? '{}'));
}

const observer = new IntersectionObserver(
	(entries) => {
		for (const entry of entries.filter((entry) => entry.isIntersecting)) {
			observer.unobserve(entry.target);
			start(entry.target);
		}
	},
	{rootMargin: '400px'},
);

/** Scripts of plugins run in any order, also after the page is complete. */
function add(name, run) {
	islands.set(name, run);

	for (const element of document.querySelectorAll(
		`[data-island="${CSS.escape(name)}"]`,
	)) {
		observer.observe(element);
	}
}

/** A Vue component that replaces what is in the element. Vue is loaded only for this. */
function vue(load) {
	return async (element, props) => {
		const [{createApp}, component] = await Promise.all([import('vue'), load()]);

		createApp(component.default ?? component, props).mount(element);
	};
}

export default {add, vue};
