/** What the journey through a server does besides, see journey.mjs of the core: a section, an author who submits and posts, and one whose preprint a moderator posts. */
import {addGalley} from '../../vendor/pkp/galleys/tests/browser/addGalley.mjs';
import {
	publishWork,
	readWork,
} from '../../vendor/pkp/core/tests/browser/steps/manager.mjs';
import {
	assign,
	openWork,
} from '../../vendor/pkp/core/tests/browser/steps/submission.mjs';

const title = 'On the colours of moss';
const moderated = 'On the spores of moss';
const licence = 'https://example.org/licence';
const article = 'https://doi.org/10.1234/moss';

async function makeSection(journey) {
	const {page, context, logInAs, open, button, panel, savePanel} = journey;
	await logInAs('manager');
	await open(`${context}/management/settings/context#sections`);
	await button('Create Section').click();
	await panel().locator('[name^=title]').first().fill('Biology');
	await panel().locator('[name^=abbreviation]').first().fill('BIO');
	await panel().locator('[name=path]').fill('biology');
	await savePanel('Save');
	await page.getByRole('row', {name: /Biology/}).waitFor();
}

/** Puts the preprint that is online into the new section. */
async function placeInSection(journey) {
	const {page, context, submission, open, button, settled} = journey;
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}`,
	);
	await page.getByRole('link', {name: 'Preprint entry'}).click();
	await page
		.locator('select[name=sectionId]')
		.selectOption({label: 'Biology'});
	await button('Save', page.locator('form')).last().click();
	await settled();
}

/** Through the wizard, with a galley and with a licence that the server does not know. `ends` is said before it is sent, `publishedAs` is the address of the article. */
async function submit(journey, title, ends, publishedAs) {
	const {page, context, logInAs, open, button, panel, settled, write} =
		journey;
	const next = async () => {
		await settled();
		await button('Continue').click();
	};

	await logInAs('author');
	await open(`${context}/submission`);
	await write('Title', title);
	await page.getByLabel('Preprints', {exact: true}).check();
	for (const consent of await page
		.locator('main')
		.getByRole('checkbox', {name: /^Yes/})
		.all()) {
		await consent.check();
	}
	await button('Begin Submission').click();
	await page.waitForURL(/submission\?id=\d+/);
	journey.work = Number(new URL(page.url()).searchParams.get('id'));

	await addGalley(journey, 'Preprint Text');
	await next();

	await write('Abstract', 'Moss is green.');
	await next();
	await next();
	await page.getByLabel('Other license URL').last().fill(licence);
	if (publishedAs) {
		await page.getByRole('radio', {name: /has been published/}).check();
		await page.locator('[name=vorDoi]').fill(publishedAs);
	} else {
		await page.getByRole('radio', {name: /not/i}).first().check();
	}
	await next();
	const answer = page.getByRole('region', {name: 'Relation status'});
	await answer.getByText(/has (not )?been published/).waitFor();
	if (publishedAs) {
		await answer
			.locator(`a[href="${publishedAs}"][target=_blank]`)
			.waitFor();
	}
	await page
		.getByRole('region', {name: 'Files'})
		.getByText('Preprint Text')
		.waitFor();

	await button('Submit').click();
	await panel().getByText(ends).waitFor();
	await button('Submit', panel()).click();
}

/** From an empty form to a preprint that everybody reads */
async function submitAsAuthor(journey) {
	const {page} = journey;
	await submit(journey, title, /post it online/);
	await page.getByRole('link', {name: 'post your preprint'}).click();
}

/** On the page that the wizard leads to. Then authors can make the next version. */
async function postAsAuthor(journey) {
	const {page, api, button, panel, settled, fromApi, report} = journey;
	const post = /^post the preprint$/i;
	await button(post).click();
	await page.waitForURL(/publication_\d+_titleAbstract/);
	await button(post).click();
	await page
		.getByRole('dialog')
		.getByText(/will be assigned .+ "Author's Original 1\.0"/)
		.waitFor();
	await button(/^post$/i, page.getByRole('dialog')).click();
	await button(post).waitFor({state: 'hidden'});
	await settled();
	await page.getByRole('link', {name: 'Create New Version'}).waitFor();

	const id = new URL(page.url()).searchParams.get('workflowSubmissionId');
	const {status, currentPublication} = await fromApi(
		`${api}/submissions/${id}`,
	);
	const version = await fromApi(
		`${api}/submissions/${id}/publications/${currentPublication.id}`,
	);
	if (status !== 'published' || version.licenseUrl !== licence) {
		report(
			`the preprint is "${status}" with licence ${version.licenseUrl}`,
		);
	}

	// Everything else of a version that is online is for the editorial team.
	await page.getByRole('link', {name: 'Relation status'}).click();
	await page.getByRole('radio', {name: /has been published/}).check();
	await page.locator('[name=vorDoi]').fill(article);
	await button('Save', page.locator('form')).last().click();
	await settled();

	await page.getByRole('link', {name: 'Galleys'}).click();
	await button('More Actions').first().click();
	await page.getByRole('menuitem', {name: 'View'}).click();
	await panel().getByText('View Galley').waitFor();
	await panel().getByText('PDF', {exact: true}).waitFor();
	await button('Close', panel()).first().click();
}

/** Both are in the archive, and each in its section. */
async function readArchive({page, context, title: first, open, report}) {
	for (const [path, titles] of [
		['preprints', [title, first]],
		['preprints/section/biology', [first]],
		['preprints/section/preprints', [title]],
	]) {
		await open(`${context}/${path}`);
		for (const one of [title, first]) {
			const isThere = await page.getByRole('link', {name: one}).count();
			if (!!isThere !== titles.includes(one)) {
				report(`"${one}" is ${isThere ? '' : 'not '}there`);
			}
		}
	}
	await page.getByRole('link', {name: title}).first().click();
	await page.getByRole('link', {name: 'PDF'}).first().waitFor();
	await page.getByRole('link', {name: article}).first().waitFor();
}

/** The server wants to see each preprint before it is online. */
async function askForModeration({
	page,
	context,
	logInAs,
	open,
	button,
	settled,
}) {
	await logInAs('manager');
	await open(`${context}/management/settings/workflow#posting`);
	await page.getByLabel(/^Authors can post their preprints/).uncheck();
	await button('Save', page.locator('form').filter({visible: true})).click();
	await settled();
}

/** The author waits, and a moderator posts. */
async function moderate(journey) {
	const {page, button, panel, logInAs, report} = journey;
	await submit(journey, moderated, /moderat|review/, article);
	await page.getByText('Submission complete').first().waitFor();
	await openWork(journey, 'mySubmissions');
	if (await button(/^post the preprint$/i, panel()).count()) {
		report('the author can post');
	}

	await logInAs('manager');
	await openWork(journey);
	await assign(journey, ['Moderator', 'sectionEditor']);
	await publishWork(journey);
}

const readPreprint = (journey) => readWork(journey, moderated);

export const steps = [
	makeSection,
	placeInSection,
	submitAsAuthor,
	postAsAuthor,
	readArchive,
	askForModeration,
	moderate,
	readPreprint,
];
