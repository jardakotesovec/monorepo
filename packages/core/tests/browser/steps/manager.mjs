/** What a manager does with a work that is ready to go online, and with the settings. */
import {openTheMenu} from './menu.mjs';
import {openWork, TITLE as WORK_TITLE} from './submission.mjs';

export async function manage(journey) {
	await journey.logInAs('manager');
	await openTheMenu(journey, {
		start: `${journey.context}/dashboard/editorial`,
		hasEachView: true,
	});
}

/** The page of the emails is behind a link in the settings. */
export async function openTheEmails({page, context, button, at, open, panel}) {
	await open(`${context}/management/settings/manageEmails`);
	await page.locator('.listPanel__item').first().waitFor();
	at('the text of an email');
	await button(/^edit: /i)
		.first()
		.click();
	await panel().getByRole('textbox').first().waitFor();
}

export async function openTheWorkflow(journey) {
	const {
		page,
		context,
		submission,
		at,
		open,
		settled,
		arrived,
		button,
		panel,
	} = journey;
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}`,
	);
	const entries = page.getByRole('dialog').locator('nav a');
	for (let i = 0; i < (await entries.count()); i++) {
		const entry = entries.nth(i);
		// Null if it is no group
		const isOpen = await entry.evaluate((link) =>
			link
				.closest('[role=treeitem], [role=button]')
				?.getAttribute('aria-expanded'),
		);
		const label = (await entry.innerText()).trim();
		if (isOpen !== 'true' && label !== 'Create New Version') {
			at(`workflow, ${label}`);
			await entry.click();
			await settled();
			await arrived();
		}
	}

	at('workflow, language of the work');
	await button('Change', page.getByRole('dialog')).first().click();
	await panel()
		.getByRole('radio', {name: /English/})
		.waitFor();
	await button('Cancel', panel()).click();
}

/** Puts a version online: the one that is ready from the start, or that of `submission`. */
export async function publish(journey, submission, publication) {
	const {page, context, api, button, at, open, panel, fromApi, report} =
		journey;
	await open(
		`${context}/dashboard/editorial?workflowSubmissionId=${submission}&workflowMenuKey=publication_${publication}_titleAbstract`,
	);
	at('publishing');
	const name = /^(publish|post|post the preprint|schedule for publication)$/i;
	await button(name).first().click();

	const requirements = page.getByRole('dialog').getByText(/requirements/i);
	const stage = page.locator('select[name=versionStage]');
	await stage.or(requirements).first().waitFor();

	if (await stage.isVisible()) {
		const stages = await stage
			.locator('option')
			.evaluateAll((all) => all.map(({value}) => value).filter(Boolean));
		await stage.selectOption(stages.at(-1));
		// Only a journal asks for an issue.
		const noIssue = page.locator(
			'input[name=issueAssignment][value=noIssue]',
		);
		if (await noIssue.count()) {
			await noIssue.check();
		}
		await button('Confirm').click();
		await requirements.first().waitFor();
	}

	await button(name, panel()).last().click();
	await button(/^(unpublish|unpost)/i).waitFor();
	const data = await fromApi(
		`${api}/submissions/${submission}/publications/${publication}`,
	);
	if (data?.status !== 'published') {
		report(`the version is "${data?.status}" afterwards`);
	}
}

export const publishTheFirst = (journey) =>
	publish(journey, journey.submission, journey.publication);

/** The work that came from an author, see submission.mjs, by its editor */
export async function publishWork(journey) {
	const {api, work, fromApi, logInAs} = journey;
	await logInAs('sectionEditor');
	await openWork(journey);
	const {currentPublication} = await fromApi(`${api}/submissions/${work}`);
	await publish(journey, work, currentPublication.id);
}

async function readPage({page, open, report}, address, title) {
	await open(address);
	if ((await page.locator('h1').first().innerText()).trim() !== title) {
		report('the page has another title');
	}
}

export async function read(journey) {
	await journey.page.context().clearCookies();
	await readPage(journey, journey.publicPage, journey.title);
}

/**
 * The page of the work and its PDF: first a guest sees the link to it, then an editor opens it, who pays for nothing. In
 * the line above it the links to go back and to download leave the title free, on a page that is read from the left and on
 * one from the right, such as in Arabic.
 */
export async function readWork(journey, title = WORK_TITLE) {
	const {page, arrived, settled, report} = journey;
	// The page of the first work ends with its id.
	const address = journey.publicPage.replace(/\d+$/, journey.work);
	await page.context().clearCookies();
	await readPage(journey, address, title);
	await page.getByRole('link', {name: 'PDF'}).first().waitFor();

	await journey.logInAs('sectionEditor');
	await readPage(journey, address, title);
	await page.getByRole('link', {name: 'PDF'}).first().click();
	await page.getByRole('link', {name: 'Download'}).first().waitFor();
	await settled();
	await arrived();
	const size = page.viewportSize();
	for (const width of [390, 1280]) {
		await page.setViewportSize({...size, width});
		for (const direction of ['ltr', 'rtl']) {
			const covering = await page.evaluate((dir) => {
				document.documentElement.dir = document.body.dir = dir;
				const [back, title, download] =
					document.querySelector('header').children;
				const text = document.createRange();
				text.selectNodeContents(title);
				const {left, right} = text.getBoundingClientRect();
				return [back, download]
					.filter((link) => {
						const box = link.getBoundingClientRect();
						return box.left < right && left < box.right;
					})
					.map((link) =>
						link.textContent.trim().replace(/\s+/g, ' '),
					);
			}, direction);
			if (covering.length) {
				report(`"${covering}" covers the title, ${direction} ${width}`);
			}
		}
	}
	await page.setViewportSize(size);
}
