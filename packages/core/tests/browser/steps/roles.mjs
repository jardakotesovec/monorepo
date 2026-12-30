/** What everybody else has in the menu: the pages of each role, opened by somebody who has only this one. */
import {openTheMenu, openTheTabs} from './menu.mjs';

/** The manager opens the menu in a step of its own. */
export async function openTheMenuOfEachRole(journey) {
	const {page, context, usernames, logInAs, settled, open} = journey;
	for (const username of usernames) {
		await logInAs(username);
		await settled();
		// Readers come to the website, where there is none.
		if (await page.locator('#app-nav').count()) {
			await openTheMenu(journey);
		}
		await open(`${context}/user/profile`);
		await openTheTabs(journey, {onTab: () => {}});
	}
}
