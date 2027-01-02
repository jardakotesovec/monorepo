import {pdf} from '../../../core/tests/browser/steps/submission.mjs';

/** Adds a PDF to the list of galleys, wherever that is open. `genre` is what the file is. */
export async function addGalley({page, button, panel, settled}, genre) {
	await button('Add galley').click();
	await panel().locator('[name=label]').fill('PDF');
	await panel().locator('[name=genreId]').selectOption({label: genre});
	await panel().locator('input[type=file]').setInputFiles(pdf('moss.pdf'));
	await settled();
	await button('Save', panel()).last().click();
	await page.getByRole('row', {name: /PDF/}).waitFor();
	await settled();
}
