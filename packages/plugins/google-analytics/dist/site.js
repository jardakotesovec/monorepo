/** Loads Google Analytics as the context has set it up, or asks the reader before. */
const place = document.querySelector('[data-google-analytics]');

if (place) {
	const id = place.dataset.googleAnalytics;

	if ('asks' in place.dataset) {
		ask(id);
	} else {
		load(id);
	}
}

function ask(id) {
	const question = place.querySelector('[data-question]');
	const change = place.querySelector('[data-change]');
	const key = `google-analytics:${place.dataset.context}`;
	const answer = remembered(key);

	if (answer === 'yes') {
		load(id, true);
	}

	// Who tells all websites not to be followed has answered already, and can still agree here.
	const isAsked = answer === null && !navigator.globalPrivacyControl;
	question.togglePopover(isAsked);
	change.hidden = isAsked;

	change.addEventListener('click', () => {
		change.hidden = true;
		question.showPopover();
		question.querySelector('h2').focus();
	});

	question.addEventListener('click', (event) => {
		const chosen = event.target.closest('[data-answer]')?.dataset.answer;

		if (!chosen) {
			return;
		}

		remember(key, chosen);
		question.hidePopover();
		change.hidden = false;
		change.focus();

		if (chosen === 'yes') {
			window[`ga-disable-${id}`] = false;
			load(id, true);
		} else {
			// If it is loaded already, it stops here. The next page is without it.
			window[`ga-disable-${id}`] = true;
			forget();
		}
	});
}

function load(id, asked = false) {
	if (document.querySelector('script[data-gtag]')) {
		return;
	}

	window.dataLayer ??= [];
	// Google wants the arguments themselves, not an array of them.
	const gtag = function () {
		window.dataLayer.push(arguments);
	};

	if (asked) {
		// The question was about statistics, not about advertising.
		gtag('consent', 'default', {
			analytics_storage: 'granted',
			ad_storage: 'denied',
			ad_user_data: 'denied',
			ad_personalization: 'denied',
		});
	}

	gtag('js', new Date());
	gtag('config', id);

	const script = document.createElement('script');
	script.async = true;
	script.dataset.gtag = '';
	script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
	document.head.append(script);
}

/** The cookies of Google Analytics are set for the domain, and we do not know for how much of it. */
function forget() {
	const parts = location.hostname.split('.');
	const domains = ['', ...parts.map((_, index) => `; domain=${parts.slice(index).join('.')}`)];

	for (const cookie of document.cookie.split('; ')) {
		const name = cookie.split('=')[0];

		if (/^_g(a|id|at)(_|$)/.test(name)) {
			domains.forEach((domain) => (document.cookie = `${name}=; path=/; max-age=0${domain}`));
		}
	}
}

/** A browser can refuse to store anything. Then the question comes again on the next page. */
function remembered(key) {
	try {
		return localStorage.getItem(key);
	} catch {
		return null;
	}
}

function remember(key, answer) {
	try {
		localStorage.setItem(key, answer);
	} catch {
		// See above.
	}
}
