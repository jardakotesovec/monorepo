/** Adds a PDF to the list of galleys, wherever that is open. `genre` is what the file is. */
export async function addGalley({page, button, panel, settled}, genre) {
	await button('Add galley').click();
	await panel().locator('[name=label]').fill('PDF');
	await panel().locator('[name=genreId]').selectOption({label: genre});
	await panel()
		.locator('input[type=file]')
		.setInputFiles({
			name: 'moss.pdf',
			mimeType: 'application/pdf',
			buffer: Buffer.from('%PDF-1.4\n%%EOF\n'),
		});
	await settled();
	await button('Save', panel()).last().click();
	await page.getByRole('row', {name: /PDF/}).waitFor();
	await settled();
}
