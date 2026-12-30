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
	const {page, context, submission, at, open, settled, arrived} = journey;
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

/** Without signing in. `file` is a link to what there is to read. */
async function readPage({page, open, report}, address, title, file) {
	await page.context().clearCookies();
	await open(address);
	if ((await page.locator('h1').first().innerText()).trim() !== title) {
		report('the page has another title');
	}
	if (file) {
		await page.getByRole('link', {name: file}).first().waitFor();
	}
}

export const read = (journey) =>
	readPage(journey, journey.publicPage, journey.title);

/** The page of the first work ends with its id. */
export const readWork = (journey) =>
	readPage(
		journey,
		journey.publicPage.replace(/\d+$/, journey.work),
		WORK_TITLE,
		'PDF',
	);
