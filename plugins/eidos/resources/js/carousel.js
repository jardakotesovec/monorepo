/** Buttons for a row of slides, see components/carousel. */
for (const carousel of document.querySelectorAll('[data-carousel]')) {
	const slides = carousel.querySelector('.carousel-slides');
	const previous = carousel.querySelector('.carousel-button-prev');
	const next = carousel.querySelector('.carousel-button-next');
	const dots = carousel.querySelector('.carousel-dots');

	const update = () => {
		const hidden = slides.scrollWidth - slides.clientWidth;
		// From right to left it counts down from zero.
		const position = Math.abs(slides.scrollLeft);

		previous.hidden = next.hidden = hidden <= 1;
		previous.disabled = position <= 1;
		next.disabled = position >= hidden - 1;

		if (dots) {
			dots.hidden = hidden <= 1;
			const shown = Math.round(position / slides.clientWidth);
			[...dots.children].forEach((dot, index) => (index === shown ? dot.setAttribute('aria-current', 'true') : dot.removeAttribute('aria-current')));
		}
	};

	const scroll = (how, distance) => {
		const forwards = getComputedStyle(slides).direction === 'rtl' ? -1 : 1;
		const behavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

		slides[how]({left: distance * forwards, behavior});
	};
	const move = (direction) => scroll('scrollBy', direction * slides.clientWidth * 0.9);

	previous.addEventListener('click', () => move(-1));
	next.addEventListener('click', () => move(1));
	[...(dots?.children ?? [])].forEach((dot, index) => dot.addEventListener('click', () => scroll('scrollTo', index * slides.clientWidth)));
	slides.addEventListener('scroll', update, {passive: true});
	// Pictures change the width when they are loaded.
	new ResizeObserver(update).observe(slides);
	slides.addEventListener('load', update, true);
	update();
}
