import Swiper from '../swiper/swiper.js';
import '../swiper/swiper.css';

for (const element of document.querySelectorAll('.swiper')) {
	const button = (direction) =>
		element.querySelector(`.swiper-button-${direction}`);

	new Swiper(element, {
		a11y: {
			prevSlideMessage: button('prev').getAttribute('aria-label'),
			nextSlideMessage: button('next').getAttribute('aria-label'),
			// They stay items of their list. "group" would leave the list without any.
			slideRole: null,
		},
		autoHeight: true,
		navigation: {prevEl: button('prev'), nextEl: button('next')},
		pagination: {
			el: element.querySelector('.swiper-pagination'),
			type: 'bullets',
		},
	});
}
