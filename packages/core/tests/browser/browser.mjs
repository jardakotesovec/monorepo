/** What all steps of a journey work with: a page that reports every answer from 400 on and every error of a script, and the usual actions on it. */
import {chromium} from 'playwright-core';

/**
 * A key that nobody has translated, such as "submission.title.short", or a code of version 3. No key are the names of
 * the settings on the page about the system, "pkp.…", and French words such as "éditeur.trice.s".
 */
const RAW_KEY =
	/##[\w.]+##|(?<![\p{L}\d_@/.-])(?!pkp\.)[a-z]\w*(?:\.[a-zA-Z]\w+){2,}(?![\p{L}\d_@/.-])/gu;

/** How long a page may take, in milliseconds. PATIENCE is for a computer that has much else to do. */
const patience = Number(process.env.PATIENCE ?? 8000);

/** @param {Object} seed - What seed.php printed: `context`, `api` … */
export async function startJourney(base, seed) {
	const browser = await chromium.launch({
		executablePath: process.env.CHROME || undefined,
	});
	const page = await (await browser.newContext()).newPage();
	page.setDefaultTimeout(patience);

	const problems = new Set();
	const opened = {count: 0};
	let where = 'login';
	const report = (problem) => problems.add(`${where}: ${problem}`);
	const at = (place) => (where = place);

	/** Does something that the API has to refuse as incomplete. */
	let isRefusal = false;
	async function refused(attempt) {
		isRefusal = true;
		await attempt();
		isRefusal = false;
	}

	// Nothing else is refused and no script fails in a page that is only opened.
	page.on('response', (response) => {
		if (isRefusal && response.status() === 422) {
			return;
		}
		if (response.status() >= 400 && response.url().startsWith(base)) {
			report(
				`${response.request().method()} ${response.url().slice(base.length)} ${response.status()}`,
			);
		}
	});
	page.on('pageerror', ({message}) => report(message));
	page.on(
		'console',
		(message) =>
			message.type() === 'error' &&
			!(isRefusal && message.text().includes('status of 422')) &&
			report(message.text()),
	);

	const button = (name, scope = page) => scope.getByRole('button', {name});
	/** The side panel or window on top */
	const panel = () => page.getByRole('dialog').last();

	// Playwright's own "networkidle" is only about the first load of a page, and a tab loads what is in it when it is opened.
	const pending = new Set();
	page.on('request', (request) => pending.add(request));
	page.on('requestfinished', (request) => pending.delete(request));
	page.on('requestfailed', (request) => pending.delete(request));
	async function settled() {
		const end = Date.now() + patience;
		for (let quiet = 0; quiet < 4 && Date.now() < end; ) {
			await page.waitForTimeout(50);
			quiet = pending.size ? 0 : quiet + 1;
		}
		if (pending.size) {
			report(`still waits for ${[...pending].map((one) => one.url())}`);
			pending.clear();
		}
	}

	/** What the API answers to the one who is signed in */
	const fromApi = (address) =>
		page.evaluate(async (url) => {
			const response = await fetch(url, {
				headers: {Accept: 'application/json'},
			});
			return (await response.json()).data;
		}, address);

	/** A title that came to nothing, such as that of a stage which only one application has */
	async function checkTheHeadings() {
		const empty = page
			.locator('h1, h2, h3, h4')
			.filter({hasNotText: /\S/, visible: true});
		for (const heading of await empty.all()) {
			if (!(await heading.locator('img, svg').count())) {
				report(
					`an empty ${await heading.evaluate(({tagName}) => tagName)}`,
				);
			}
		}
	}

	/** Nobody reads keys. */
	async function checkTheWords() {
		await checkTheHeadings();
		const text = await page.locator('body').innerText();
		for (const [key] of text.matchAll(RAW_KEY)) {
			report(`says "${key}"`);
		}
	}

	/** Something was opened: a page, a tab, an entry of a menu. */
	async function arrived() {
		opened.count++;
		await checkTheWords();
		// For somebody who compares the pages before and after a change
		if (process.env.PICTURES) {
			await page.screenshot({
				path: `${process.env.PICTURES}/${where.replace(/\W+/g, '-')}.png`,
				fullPage: true,
			});
		}
	}

	async function open(address) {
		at(address.replace(base, ''));
		await page.goto(new URL(address, base).href, {
			waitUntil: 'networkidle',
		});
		// What the page before had asked for never comes.
		pending.clear();
		await arrived();
	}

	/** @param {String} username - The name of a role, see seed.php */
	async function logInAs(username, start = seed.context) {
		await page.context().clearCookies();
		await open(`${start}/login`);
		await page.fill('[name=username]', username);
		await page.fill('[name=password]', 'journey-1234');
		await Promise.all([
			page.waitForURL((url) => !url.pathname.endsWith('/login')),
			page.press('[name=password]', 'Enter'),
		]);
	}

	/** Into a text editor, which is a page of its own */
	const write = (label, text, scope = page) =>
		scope
			.locator('.pkpFormField', {hasText: label})
			.last()
			.frameLocator('iframe')
			.locator('body')
			.fill(text);

	/** Fills in the form in the side panel, and waits until it was sent. */
	async function savePanel(name, values = {}) {
		const form = await panel().locator('form').last().elementHandle();
		for (const [label, value] of Object.entries(values)) {
			await panel().getByLabel(label).first().fill(value);
		}
		await button(name, panel()).last().click();
		// Not the panel, because the workflow is in one as well.
		await form.waitForElementState('hidden');
		await settled();
	}

	return {
		...seed,
		base,
		page,
		problems,
		refused,
		opened,
		report,
		at,
		button,
		panel,
		settled,
		fromApi,
		arrived,
		checkTheWords,
		open,
		logInAs,
		write,
		savePanel,
		close: () => browser.close(),
	};
}
