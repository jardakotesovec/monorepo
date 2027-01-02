/**
 * What the journey through a press does besides, see journey.mjs of the core: a series, the catalog, a chapter, what the
 * book trade has to know, and a book that comes from its author through both reviews to its readers.
 */
import {
	assign,
	copyedit,
	decide,
	openWork,
	produce,
	revise,
	submit,
	upload,
} from '../../vendor/pkp/core/tests/browser/steps/submission.mjs';
import {
	readReview,
	recommend,
	review,
} from '../../vendor/pkp/core/tests/browser/steps/review.mjs';
import {
	publishWork,
	readWork,
} from '../../vendor/pkp/core/tests/browser/steps/manager.mjs';

const second = 'On the growth of fern';
const genre = 'Book Manuscript';

async function makeSeries(journey) {
	const {page, context, open, button, savePanel} = journey;
	await open(`${context}/management/settings/context#sections`);
	await button('Create Series').click();
	await page.getByRole('dialog').locator('[name^=title]').first().waitFor();
	await savePanel('Save', {
		Title: 'Green Books',
		Path: 'green',
	});
	await page.getByRole('row', {name: /Green Books/}).waitFor();
}

/** Makes an edited volume of the book, and a chapter whose form then has a date and a licence. */
async function makeChapter(journey) {
	const {page, context, submission, logInAs, open, button, savePanel} =
		journey;
	await logInAs('manager');
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}`,
	);
	await button('Submission Type').click();
	const dialog = page.getByRole('dialog').last();
	await dialog.getByLabel(/^Edited Volume/).check();
	await dialog.getByLabel(/^Each chapter/).check();
	await button('Save', dialog).click();
	await button('Edited Volume').waitFor();

	await page.getByRole('link', {name: 'Chapters'}).click();
	await button('Add Chapter').click();
	await page.locator('input[name=publicationDate]').waitFor();
	await savePanel('Save', {
		Title: 'On spores',
		'License URL': 'https://example.org/licence',
	});
	await page.getByText('On spores').first().waitFor();
}

/** The audience of the book, an agent, and a paperback that this agent sells in Canada. */
async function sellBook(journey) {
	const {
		page,
		api,
		context,
		submission,
		open,
		button,
		panel,
		settled,
		savePanel,
		fromApi,
		report,
	} = journey;
	const workflow = `${context}/dashboard/editorial?workflowSubmissionId=${submission}`;
	const choose = (name, value) =>
		panel().locator(`select[name=${name}]`).selectOption(value);

	await open(`${workflow}&workflowMenuKey=marketing_audience`);
	await choose('audience', '02');
	await button('Save', panel()).click();
	await settled();

	await open(`${workflow}&workflowMenuKey=marketing_representatives`);
	await button('Add Representative').click();
	await panel().getByLabel('Agent').check();
	await choose('role', '08');
	await savePanel('Save', {Name: 'Agents of Vancouver'});

	await open(workflow);
	await page.getByRole('link', {name: 'Publication Formats'}).click();
	await button('Add publication format').click();
	await panel().getByLabel('Physical format').check();
	await savePanel('Save', {
		Name: 'Paperback',
		'ISBN-13': '978-951-98548-9-2',
	});
	await button('More Actions: Paperback').click();
	await page.getByRole('menuitem', {name: 'Metadata'}).click();
	await page.getByRole('row', {name: /978-951-98548-9-2/}).waitFor();

	await button('Add Market').click();
	await panel().getByRole('combobox').first().fill('canada');
	await page.getByRole('option', {name: 'Canada (CA)'}).click();
	await choose('currencyCode', 'CAD');
	await choose('agentId', {label: 'Agents of Vancouver'});
	await panel().locator('[name=marketDate]').fill('20260210');
	await panel().locator('[name=price]').fill('29.95');
	await savePanel('Save');
	await page
		.getByRole('row', {name: /Agents of Vancouver.*29.95 CAD/})
		.waitFor();

	await choose('productCompositionCode', '00');
	await panel().getByLabel('Height', {exact: true}).fill('229');
	await button('Save', panel()).click();
	await settled();

	const {audience, publications} = await fromApi(
		`${api}/submissions/${submission}`,
	);
	const formats = `${api}/submissions/${submission}/publications/${publications.at(-1).id}/publicationFormats`;
	const [{id, entryKey}] = await fromApi(formats);
	const product = await fromApi(`${formats}/${id}/product`);
	const saved = [
		audience,
		entryKey,
		product.height,
		product.heightUnitCode,
		...product.markets[0].countriesIncluded,
	].join();
	if (saved !== '02,BC,229,mm,CA') {
		report(`the trade is told "${saved}"`);
	}
}

/** Puts the series into the catalog entry of the book that is online. */
async function placeInSeries({
	page,
	context,
	submission,
	open,
	button,
	settled,
}) {
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}`,
	);
	await page.getByRole('link', {name: 'Catalog Entry'}).click();
	await page
		.locator('select[name=sectionId]')
		.selectOption({label: 'Green Books'});
	await page.locator('[name=seriesPosition]').fill('Book 1');
	await button('Save', page.locator('form')).last().click();
	await settled();
}

/** One series is enough to choose from, as other books are in none. */
async function filterBySeries(journey) {
	const {page, context, title, open, button, panel, settled, report} =
		journey;
	const books = (name) => page.getByRole('row', {name: new RegExp(name)});
	await open(`${context}/dashboard/editorial?view=active`);
	const before = await books('growth of fern').count();
	await button('Filters').click();
	await panel().getByLabel('Green Books').check();
	await button('Apply', panel()).click();
	await settled();
	const after = await books('growth of fern').count();
	if (!before || after) {
		report(`the other book is there ${before} times, and then ${after}`);
	}
	await open(
		`${context}/dashboard/editorial?view=published&sectionIds=${new URL(page.url()).searchParams.get('sectionIds')}`,
	);
	await books(title).waitFor();
}

/** Adds a book, features both, and turns their order around. */
async function orderCatalog(journey) {
	const {
		page,
		api,
		context,
		title,
		open,
		button,
		panel,
		settled,
		savePanel,
		fromApi,
		report,
	} = journey;
	await open(`${context}/manageCatalog`);
	await button('Add Entry').click();
	await panel().getByRole('combobox').fill('fern');
	await page.getByRole('option', {name: second}).click();
	await savePanel('Add Selected to Catalog');

	for (const name of [title, second]) {
		await page
			.getByRole('checkbox', {name: `Featured: ${name}`})
			.press('Space');
		await settled();
	}
	const titles = async () =>
		(await fromApi(`${api}/catalog?isFeatured=1`)).map(
			(book) => book.title.en,
		);
	const before = await titles();

	await button('Order').click();
	await button(`Decrease position of ${second}`).click();
	await button('Save Order').click();
	await settled();
	const after = await titles();
	if (before.length !== 2 || after.join() !== [...before].reverse().join()) {
		report(`the order was "${before}" and is "${after}"`);
	}

	// The book is new in its series, and only there.
	await page
		.locator('select[name=sectionId]')
		.selectOption({label: 'Green Books'});
	await settled();
	await page
		.getByRole('checkbox', {name: `New release in series: ${title}`})
		.press('Space');
	await settled();
	const [inSeries] = await fromApi(
		`${api}/catalog?sectionId=${new URL(page.url()).searchParams.get('sectionId')}`,
	);
	if (!inSeries?.isNewRelease || inSeries.isFeatured) {
		report('the book is not only a new release in its series');
	}
}

/** What readers see of it. In the series the book is there twice, among the new releases and among all */
async function readCatalog({page, context, title, open, report}) {
	for (const [path, times] of [
		['catalog', 1],
		['catalog/series/green', 2],
		['catalog/newReleases', 0],
	]) {
		await open(`${context}/${path}`);
		const found = await page.getByRole('heading', {name: title}).count();
		if (found !== times) {
			report(`the book is there ${found} times and not ${times}`);
		}
	}
}

/** Lets readers pay by hand, sets a price for a file, and confirms the payment of somebody who had asked for it. */
async function sellFile(journey) {
	const {
		page,
		api,
		context,
		open,
		button,
		panel,
		settled,
		savePanel,
		fromApi,
		report,
	} = journey;
	await open(`${context}/management/settings/distribution#payments`);
	const payments = page.locator('form').filter({visible: true});
	await payments.locator('[name=paymentsEnabled]').check();
	await payments.locator('[name=currency]').selectOption('CAD');
	await payments
		.locator('[name=paymentPluginName]')
		.selectOption('ManualPayment');
	await payments
		.locator('[name=manualPaymentInstructions]')
		.fill('Send a cheque.');
	await button('Save', payments).click();
	await settled();

	const [{id}] =
		(await fromApi(`${api}/submissions?searchPhrase=fern`)) ?? [];
	await open(`${context}/dashboard/editorial?workflowSubmissionId=${id}`);
	await page.getByRole('link', {name: 'Publication Formats'}).click();
	await button('More Actions: Fern.pdf').click();
	await page.getByRole('menuitem', {name: 'Set Terms'}).click();
	await panel().getByLabel('Direct Sales').check();
	await savePanel('Save', {'Price (CAD)': '9.90'});
	await page.getByRole('row', {name: /Fern.pdf.*9.90 CAD/}).waitFor();

	await open(`${context}/payments`);
	await button(/^More Actions/).click();
	await page.getByRole('menuitem', {name: 'Mark as Paid'}).click();
	await button('Yes', page.getByRole('dialog')).click();
	await settled();
	const paid = await fromApi(`${api}/payments`);
	if (paid.length !== 1 || paid[0].type !== 'purchaseFile') {
		report(`paid is ${JSON.stringify(paid)}`);
	}
}

/** Gives the chapter a name of the press and a DOI, with which it has a page of its own. */
async function identifyChapter(journey) {
	const {
		page,
		api,
		context,
		title,
		submission,
		publication,
		open,
		button,
		panel,
		settled,
		savePanel,
		fromApi,
		report,
	} = journey;
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}`,
	);
	await page.getByRole('link', {name: 'Chapters'}).click();
	await button('More Actions: On spores').click();
	await page.getByRole('menuitem', {name: 'Edit'}).click();
	await panel()
		.getByLabel(/on its own page/)
		.check();
	await savePanel('Save', {'Publisher ID': 'spores-1'});

	await open(`${context}/dois`);
	await page.getByRole('checkbox', {name: `Select: ${title}`}).check();
	await button('Bulk Actions').click();
	await button('Assign DOIs').click();
	await button('Assign DOIs', panel()).click();
	await settled();
	const [{doi, publisherId}] = await fromApi(
		`${api}/submissions/${submission}/publications/${publication}/chapters`,
	);
	if (!doi?.startsWith('10.1234/') || publisherId !== 'spores-1') {
		report(`the chapter is ${doi} and ${publisherId}`);
	}
}

async function submitBook(journey) {
	await submit(journey, {
		genre,
		choose: ({page}) => page.getByLabel(/^Monograph/).check(),
	});
	await journey.logInAs('manager');
	await openWork(journey);
	await assign(journey, ['Series editor', 'sectionEditor']);
	await assign(journey, ['Press editor', 'editor'], true);
}

/** By somebody of the press. Whoever only recommends does so here. */
async function reviewInside(journey) {
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Send to Internal Review');
	await review(journey, {
		reviewer: 'internalReviewer',
		guidelines: 'Does it fit our list?',
	});
	await readReview(journey, 'sectionEditor');
	await recommend(journey, 'editor', 'Recommend Send to External Review');
}

async function reviseBook(journey) {
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Request Revisions', /will not be subject/);
	await revise(journey, {genre});
}

async function reviewOutside(journey) {
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Send to External Review');
	await review(journey, {
		reviewer: 'externalReviewer',
		guidelines: 'Be fair to the moss.',
	});
	await readReview(journey, 'sectionEditor');
	await decide(journey, 'Accept Submission');
	await copyedit(journey, {genre});
}

/** An electronic format with the book in it, that readers can have for nothing */
async function makeFormat(journey) {
	const {page, button, panel, settled, savePanel} = journey;
	await button('Add publication format').click();
	await panel().locator('select[name=entryKey]').selectOption('EA');
	await savePanel('Save', {Name: 'PDF'});
	await button('Select Files', panel()).click();
	await panel()
		.getByLabel(/all accessible workflow stages/)
		.check();
	await panel()
		.locator('td input[type=checkbox]:enabled')
		.first()
		.press('Space');
	await button('OK', panel()).click();
	await settled();
	await upload(journey, button('Upload File', panel()), genre, 'book.pdf');

	await button('More Actions: book.pdf').click();
	await page.getByRole('menuitem', {name: 'Set Terms'}).click();
	await panel().getByLabel('Open Access').check();
	await savePanel('Save');

	await button('More Actions: PDF').click();
	await page.getByRole('menuitem', {name: 'Enable'}).click();
	await button('OK', panel()).click();
	await settled();
}

const produceBook = (journey) =>
	produce(journey, {
		tab: 'Publication Formats',
		make: () => makeFormat(journey),
	});

/** Emails of version 3 name the review by its number, bookmarks by its name. */
async function openTheReviewInside({page, context, work, logInAs, open}) {
	await logInAs('sectionEditor');
	for (const address of [
		`workflow/index/${work}/2`,
		`workflow/internalReview/${work}`,
		`en/dashboard/editorial?workflowSubmissionId=${work}&workflowMenuKey=workflow_2`,
	]) {
		await open(`${context}/${address}`);
		await page
			.getByRole('heading', {name: /Internal Review \(Round 1\)/i})
			.waitFor();
	}
}

export const steps = [
	makeChapter,
	identifyChapter,
	sellBook,
	makeSeries,
	placeInSeries,
	filterBySeries,
	orderCatalog,
	readCatalog,
	sellFile,
	submitBook,
	reviewInside,
	reviseBook,
	reviewOutside,
	produceBook,
	publishWork,
	openTheReviewInside,
	readWork,
];
