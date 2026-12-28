/**
 * Scrolls an element to the top of the window, or of a scrolling container.
 *
 * It jumps at once for those who asked their system for less motion (WCAG
 * 2.3.3). Tests in a browser ask for it too, or a click can land on what has
 * moved under the pointer. A stylesheet with `scroll-behavior: smooth` would
 * also change the scrolling of the browser itself, which such tests wait for.
 */
export function useScrollTo() {
	/** Asked each time, because the setting can change while the page is open */
	function prefersReducedMotion() {
		return (
			typeof window.matchMedia === 'function' &&
			window.matchMedia('(prefers-reduced-motion: reduce)').matches
		);
	}

	/**
	 * Scroll an element into view at the top of its scrolling ancestor
	 *
	 * @param {string|Element|{$el: Element}} target A selector, an element
	 *   or a component instance
	 * @param {Object} [options]
	 * @param {number} [options.offset=0] Pixels to stop short of the element;
	 *   negative leaves room above it (-50 keeps it clear of a sticky header)
	 * @param {Element} [options.container] A scrolling ancestor to scroll
	 *   instead of the window
	 */
	function scrollTo(target, {offset = 0, container = null} = {}) {
		const element =
			typeof target === 'string' ? document.querySelector(target) : target;
		const el = element && element.$el ? element.$el : element;
		if (!el || typeof el.getBoundingClientRect !== 'function') {
			return;
		}
		const behavior = prefersReducedMotion() ? 'instant' : 'smooth';
		const top = el.getBoundingClientRect().top + offset;
		if (container) {
			container.scrollTo({
				top: container.scrollTop + top - container.getBoundingClientRect().top,
				behavior,
			});
			return;
		}
		window.scrollTo({top: window.scrollY + top, behavior});
	}

	return {scrollTo};
}
