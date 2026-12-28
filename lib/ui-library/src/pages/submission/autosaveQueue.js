/** How long to wait after a change, for more of them */
const DELAY = 2000;
/** How soon to try again when the server did not answer. Twice as long each time. */
const FIRST_RETRY = 4000;
const LONGEST_RETRY = 30000;

/**
 * Sends changes shortly after they were made. Until they arrive they are also
 * kept in the browser, so that nothing is lost when the connection is, or the
 * window is closed.
 *
 * @param {Object} options
 * @param {Function} options.send - `async (target, body)`, returns one of
 *   `{outcome: 'saved'}`, `{outcome: 'refused', names: […]}` with the names of the
 *   values that cannot be saved as they are, `{outcome: 'failed'}` and
 *   `{outcome: 'forbidden'}`, which is not sent again before something else changes
 * @param {Object} options.storage - `read()`, `write(changes)`, `clear()`
 * @param {Function} options.onStatus - Is called with `saving`, `saved`, `idle`, `failed` or `forbidden`
 */
export function createAutosaveQueue({send, storage, onStatus}) {
	/** By target, e.g. "publication": the values that were changed */
	let waiting = {};
	/** What is on its way */
	let sending = {};
	let timer = null;
	let retry = FIRST_RETRY;
	let running = null;

	const isEmpty = () => !Object.keys(waiting).length;

	/** Also what is on its way: it is saved only when the server says so. */
	function store() {
		const changes = {...waiting};
		for (const [target, body] of Object.entries(sending)) {
			changes[target] = {...body, ...waiting[target]};
		}
		if (Object.keys(changes).length) {
			storage.write({timestamp: Date.now(), changes});
		} else {
			storage.clear();
		}
	}

	function schedule(delay) {
		clearTimeout(timer);
		timer = setTimeout(flush, delay);
	}

	/** Changes that came while others were sent are newer. */
	function putBack(target, body) {
		waiting = {...waiting, [target]: {...body, ...waiting[target]}};
	}

	async function run() {
		let hasSaved = false;
		onStatus('saving');

		while (!isEmpty()) {
			const [[target, body]] = Object.entries(waiting);
			delete waiting[target];
			sending = {[target]: body};
			const {outcome, names = []} = await send(target, body);
			sending = {};

			if (outcome === 'failed' || outcome === 'forbidden') {
				putBack(target, body);
				store();
				onStatus(outcome);
				if (outcome === 'failed') {
					schedule(retry);
					retry = Math.min(retry * 2, LONGEST_RETRY);
				}
				return false;
			}

			retry = FIRST_RETRY;
			hasSaved ||= outcome === 'saved';
			const rest = Object.fromEntries(
				Object.entries(body).filter(([name]) => !names.includes(name)),
			);
			if (
				outcome === 'refused' &&
				names.length &&
				Object.keys(rest).length &&
				Object.keys(rest).length < Object.keys(body).length
			) {
				// The others are fine.
				putBack(target, rest);
			}
			store();
		}

		onStatus(hasSaved ? 'saved' : 'idle');
		return true;
	}

	/** Sends everything now. False if the server could not be reached. */
	async function flush() {
		clearTimeout(timer);
		while (running) {
			await running;
		}
		if (isEmpty()) {
			return true;
		}
		running = run();
		try {
			return await running;
		} finally {
			running = null;
		}
	}

	function add(target, changes) {
		waiting = {...waiting, [target]: {...waiting[target], ...changes}};
		store();
		// While the server does not answer the next attempt is planned already.
		if (retry === FIRST_RETRY) {
			schedule(DELAY);
		}
	}

	return {
		add,
		flush,
		/** What has not arrived yet, for one target */
		getWaiting: (target) => waiting[target] ?? {},
		hasWaiting: () => !isEmpty() || !!running,
		/** Without sending what waits. The browser keeps it for the next visit. */
		stop: () => clearTimeout(timer),
		discard: () => {
			clearTimeout(timer);
			waiting = {};
			sending = {};
			store();
		},
	};
}
