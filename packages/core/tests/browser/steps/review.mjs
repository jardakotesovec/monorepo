/** One round of review: an editor asks somebody, who answers and writes, and reads what came. Another one recommends. */
import {decide, openWork} from './submission.mjs';

/** The formats in which an editor saves a review. The answer is a file, which leaves the page where it is. */
async function saveReview({page, button, panel, report}) {
	for (const [option, start] of [
		[/\(PDF\)/, '%PDF-'],
		[/\(XML\)/, '<?xml'],
	]) {
		await button('Download Review Form', panel()).click();
		const [download] = await Promise.all([
			page.waitForEvent('download'),
			page.getByRole('menuitem', {name: option}).last().click(),
		]);
		const chunks = [];
		for await (const chunk of await download.createReadStream()) {
			chunks.push(chunk);
		}
		if (!Buffer.concat(chunks).toString('latin1').startsWith(start)) {
			report(`the review as ${option} does not start with ${start}`);
		}
	}
}

/** @param {String} reviewer - The username */
async function askReviewer(journey, reviewer) {
	const {page, button, panel, settled, savePanel} = journey;
	await button('Add Reviewer', panel()).click();
	await settled();
	await button('Create New Reviewer', panel()).click();
	await panel().getByText('Appear on the masthead').waitFor();
	await settled();
	await button('Back to Search', panel()).click();
	await button(`Select ${reviewer} Moss`, panel()).click();
	await panel().locator('form').waitFor();
	await settled();
	await savePanel('Add Reviewer');
	await page.getByText(`${reviewer} Moss`).first().waitFor();
}

/** From the list of requests to the last step of the wizard. `guidelines` is what the reviewer has to find there. */
async function writeReview(journey, reviewer, guidelines) {
	const {
		page,
		context,
		work,
		button,
		panel,
		open,
		settled,
		write,
		checkTheWords,
	} = journey;
	const step = async (name) => {
		await settled();
		await checkTheWords();
		await button(name).click();
	};

	await journey.logInAs(reviewer);
	await open(`${context}/dashboard/reviewAssignments`);
	await page
		.getByRole('row', {name: new RegExp(`^\\s*${work}\\b`)})
		.locator('a, button')
		.last()
		.click();
	await button(/^Accept Review/).waitFor();
	for (const consent of await page
		.locator('main')
		.getByRole('checkbox')
		.all()) {
		await consent.check();
	}
	await step(/^Accept Review/);
	await page.getByText(guidelines).waitFor();
	await step('Continue to Step #3');
	await write('For author and editor', 'Moss has rhizoids.');
	await write(/^For editor/, 'Please ask again.');
	const recommendation = page.locator('select[name=recommendationId]');
	if (await recommendation.count()) {
		await recommendation.selectOption({index: 1});
	}
	await step('Submit Review');
	await button('Submit Review', panel()).click();
	await page.getByRole('heading', {name: 'Review Submitted'}).waitFor();
	await settled();
	await checkTheWords();
	// Everything is saved, so nothing is asked on the way out.
	await page.getByRole('link', {name: 'Start A New Submission'}).click();
	await page.waitForURL(({pathname}) => !pathname.includes('/reviewer/'));
	await settled();
}

/** On the open page of the work, after the decision to send it there */
export async function review(journey, {reviewer, guidelines}) {
	await askReviewer(journey, reviewer);
	await writeReview(journey, reviewer, guidelines);
}

/** The editor reads it, saves it as a file, and says that it is complete. */
export async function readReview(journey, editor) {
	const {page, button, panel, settled, checkTheWords} = journey;
	await journey.logInAs(editor);
	await openWork(journey);
	await button(/^Read Review/, panel()).click();
	await panel().getByText('Moss has rhizoids.').waitFor();
	await settled();
	await checkTheWords();
	await saveReview(journey);
	await button('Mark as Complete', panel()).click();
	await page.getByText('Mark this review as complete?').waitFor();
	await button('Mark as Complete', panel()).click();
	await settled();
	await openWork(journey);
}

/** All that is wrong with a letter is said at once. */
async function sendIncompleteLetter({page, button, settled, refused}) {
	const main = page.locator('main');
	const subject = main.getByLabel(/^Subject/);
	const written = await subject.inputValue();
	if (!(await main.getByLabel(/^CC/).count())) {
		await button('Add CC/BCC', main).click();
	}
	await subject.fill('');
	await main.getByLabel(/^CC/).fill('nobody');
	await refused(async () => {
		await button('Record Decision', main).click();
		await main.getByText('This field is required.').first().waitFor();
		await main
			.getByText('This is not a valid email address.')
			.first()
			.waitFor();
		await settled();
	});
	await subject.fill(written);
	await main.getByLabel(/^CC/).fill('');
}

/** Somebody who does not decide says what should be done. */
export async function recommend(journey, editor, recommendation) {
	await journey.logInAs(editor);
	await openWork(journey);
	await decide(journey, recommendation, null, () =>
		sendIncompleteLetter(journey),
	);
}
