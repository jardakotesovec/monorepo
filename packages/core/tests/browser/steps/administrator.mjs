/** The pages of the site, the order of the contexts, the form for a new one, and the page to set one up. */
import {openTheMenu, openTheTabs} from './menu.mjs';

export async function administer(journey) {
	const {page, context, button, at, open, panel, logInAs} = journey;
	await logInAs('administrator', '/index');
	await openTheMenu(journey, {start: '/index/admin'});
	await open('/index/admin/contexts');
	at('the order of contexts');
	const order = button(/^Order$/, page.locator('main'));
	await order.click();
	await button('Increase position of Fern').click();
	await button('Save Order').click();
	await order.waitFor();
	await page.reload();
	await page
		.locator('main tbody tr:first-child', {hasText: 'Fern'})
		.waitFor();
	at('a new context');
	await button(/^create/i, page.locator('main')).click();
	await panel().locator('form').waitFor();
	await open(`${context}/management/settings/wizard`);
	await openTheTabs(journey);
}
