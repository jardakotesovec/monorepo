/** Opens all that somebody has in the menu, every tab of these pages, and saves each form of settings as it is. */

/** The language that the context gets, see languages.mjs */
export const LOCALE = 'fr_CA';

/** Settings do not change when somebody saves what is there. */
async function save({page, button, settled, fromApi, report}, form) {
	const address = await form.evaluate(({action}) => action);
	const before = await fromApi(address);
	try {
		await Promise.all([
			page.waitForResponse(
				(response) =>
					response.url() === address &&
					response.request().method() !== 'GET',
			),
			button(/^(Save|Enregistrer)$/, form).click(),
		]);
	} catch {
		return report('the form was not sent');
	}
	await settled();
	const after = await fromApi(address);
	for (const [name, value] of Object.entries(before)) {
		// Where nothing was chosen, the form has what holds then, such as the usual formats of dates.
		const isEmpty = ['null', '""', '{}', '[]'].includes(
			JSON.stringify(value),
		);
		const [old, saved] = [
			value,
			withoutNewLanguage(value, after[name]),
		].map((one) => JSON.stringify(one));
		if (!isEmpty && old !== saved) {
			report(`saving changes ${name}: ${old}, ${saved}`);
		}
	}
}

/** The same holds for the language that was added, see languages.mjs: a text in it is no change of the others. */
function withoutNewLanguage(former, value) {
	if (!former?.en || LOCALE in former) {
		return value;
	}
	return Object.fromEntries(
		Object.entries(value).filter(([locale]) => locale !== LOCALE),
	);
}

async function saveAll(journey, scope) {
	for (const form of await scope.locator('form[method=PATCH]').all()) {
		if (await journey.button(/^(Save|Enregistrer)$/, form).count()) {
			await save(journey, form);
		}
	}
}

/**
 * Each tab and those within it.
 *
 * @param {Function} [options.onTab] - Gets `(journey, scope)` of each that has no others in it, and of a page without tabs. Settings are saved, their action is the address with the values.
 */
export async function openTheTabs(
	journey,
	{onTab = saveAll, scope = journey.page.locator('main'), above} = {},
) {
	const {page, at, settled, arrived} = journey;
	const list = scope.getByRole('tablist').first();
	if (!(await list.count())) {
		return onTab(journey, scope);
	}
	const place = above ?? new URL(page.url()).pathname;
	for (const tab of await list.getByRole('tab').all()) {
		const id = await tab.getAttribute('aria-controls');
		const here = at(`${place}#${id}`);
		await tab.click();
		await settled();
		await arrived();
		await openTheTabs(journey, {
			onTab,
			scope: page.locator(`[id="${id}"]`),
			above: here,
		});
	}
}

/**
 * All that somebody has in the menu
 *
 * @param {String} [options.start] - A page with the menu. Without it the one that is open.
 * @param {boolean} [options.hasEachView] - Otherwise only one of the lists on each page, which differ by what follows "?"
 */
export async function openTheMenu(journey, {start, hasEachView = false} = {}) {
	const {page, base, button, open} = journey;
	if (start) {
		await open(start);
	}
	const links = page.locator('#app-nav a');
	const groups = page.locator('#app-nav [aria-expanded=false]');
	await links.first().waitFor();

	// What is in a closed group is not in the page.
	const found = new Map();
	const collect = async () => {
		for (const href of await links.evaluateAll((all) =>
			all.map((link) => link.href),
		)) {
			found.set(hasEachView ? href : href.split('?')[0], href);
		}
	};
	await collect();
	for (const label of await groups.allInnerTexts()) {
		await button(label.trim(), page.locator('#app-nav')).click();
		await page.waitForTimeout(150);
		await collect();
	}

	for (const href of found.values()) {
		if (href.startsWith(base) && !href.includes('signOut')) {
			await open(href);
			await openTheTabs(journey);
		}
	}
}
