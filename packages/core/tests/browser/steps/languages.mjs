/** The context gets a second language, and a manager works in it. */
import {LOCALE, openTheMenu} from './menu.mjs';

/** In the forms, whose fields are then there in both languages. The website has it from the start. */
export async function addFrench({page, context, logInAs, open, settled}) {
	await logInAs('manager');
	await open(`${context}/management/settings/website#setup/languages`);
	await page
		.getByRole('checkbox', {name: 'Forms: French (Canada)'})
		.press('Space');
	await settled();
}

export async function workInFrench(journey) {
	const {page, context, report} = journey;
	await openTheMenu(journey, {
		start: `${context}/${LOCALE}/dashboard/editorial`,
	});
	const language = await page.locator('html').getAttribute('lang');
	if (!language.startsWith('fr')) {
		report(`the language is ${language}`);
	}
}

/** What was written before stays in its language. */
export async function readInFrench({
	page,
	publicPage,
	context,
	title,
	open,
	report,
}) {
	await page.context().clearCookies();
	await open(publicPage.replace(context, `${context}/${LOCALE}`));
	if ((await page.locator('h1').first().innerText()).trim() !== title) {
		report('the page has another title');
	}
}
