/**
 * The way of a work from its author to production, each part done by the one whose task it is: the author submits and
 * revises, a manager assigns, an editor decides. The applications put it together in their steps.mjs. The first step
 * notes the id of the work as `journey.work`.
 */

export const TITLE = 'On the roots of moss';

/** An empty page, which a viewer can open */
function emptyPage() {
	const objects = [
		'<</Type/Catalog/Pages 2 0 R>>',
		'<</Type/Pages/Kids[3 0 R]/Count 1>>',
		'<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<<>>>>',
	];
	let text = '%PDF-1.4\n';
	const places = objects.map((object, index) => {
		const place = text.length;
		text += `${index + 1} 0 obj${object}endobj\n`;
		return `${String(place).padStart(10, '0')} 00000 n \n`;
	});
	return `${text}xref\n0 4\n0000000000 65535 f \n${places.join('')}trailer<</Size 4/Root 1 0 R>>\nstartxref\n${text.length}\n%%EOF\n`;
}

export const pdf = (name) => ({
	name,
	mimeType: 'application/pdf',
	buffer: Buffer.from(emptyPage()),
});

/** The workflow of the work, as an editor or as its author sees it */
export async function openWork({context, work, open}, list = 'editorial') {
	await open(`${context}/dashboard/${list}?workflowSubmissionId=${work}`);
}

/** Through the wizard, with everything that it asks for: `genre` is what the file is, `choose` a further question of the application */
export async function submit(journey, {genre, choose, title = TITLE}) {
	const {page, context, button, panel, open, write, settled, savePanel} =
		journey;
	const next = async () => {
		await settled();
		await button('Continue').click();
		await settled();
	};

	await journey.logInAs('author');
	await open(`${context}/submission`);
	await write('Title', title);
	await choose?.(journey);
	for (const consent of await page
		.locator('main')
		.getByRole('checkbox')
		.all()) {
		await consent.check();
	}
	await button('Begin Submission').click();
	await page.waitForURL(/submission\?id=\d+/);
	journey.work = Number(new URL(page.url()).searchParams.get('id'));

	await page
		.locator('main input[type=file]')
		.first()
		.setInputFiles(pdf('roots.pdf'));
	await button(genre).first().click();
	await next();

	await write('Abstract', 'Moss has no roots.');
	await page
		.getByLabel(/^Keywords/)
		.first()
		.fill('moss');
	await page.keyboard.press('Enter');
	await next();

	await button('Add Contributor').click();
	await panel().locator('select[name=country]').selectOption('CA');
	await panel().getByLabel('Author', {exact: true}).check();
	await savePanel('Save', {
		'Given Name': 'Thistle',
		'Family Name': 'Bogwater',
		Email: 'bogwater@example.org',
	});
	await page.getByText('Thistle Bogwater').first().waitFor();
	await next();

	await next();
	await button('Submit').click();
	await button('Submit', panel()).click();
	await page.getByText('Submission complete').first().waitFor();
}

/** @param {String[]} role - What the group is called, and the username of somebody in it */
export async function assign(
	{page, button, panel, settled, savePanel},
	[group, username],
	recommendOnly,
) {
	await button('Assign', panel()).click();
	await panel()
		.locator('select[name=userGroupId]')
		.selectOption({label: group});
	await settled();
	await panel().getByRole('radio', {name: username}).check();
	if (recommendOnly) {
		await panel()
			.getByLabel(/only allowed to recommend/)
			.check();
	}
	await savePanel('Assign');
	await page.getByText(`${username} Moss`).first().waitFor();
}

/** Takes a decision with its letters and files as they are offered. `name` is what the button says, `tryBefore` something to do on the last step. */
export async function decide(
	{page, button, panel, settled, at, checkTheWords},
	name,
	choose,
	tryBefore,
) {
	at(`decision, ${name}`);
	await button(name, panel()).click();
	if (choose) {
		await panel().getByLabel(choose).check();
		await button(/^(Continue|Next)/, panel())
			.last()
			.click();
	}
	await page.waitForURL(/\/decision/);
	const record = button('Record Decision', page.locator('main'));
	const next = button('Continue', page.locator('main'));
	await record.or(next).waitFor();
	await settled();
	await checkTheWords();
	while (!(await record.count())) {
		await next.click();
		await settled();
	}
	await tryBefore?.();
	await record.click();
	await button('View Submission Summary', panel()).click();
	await page.waitForURL((url) => !url.pathname.includes('/decision'));
	await settled();
	await checkTheWords();
}

/** Into a list of files in the workflow, in the window with three steps */
export async function upload(
	{page, button, panel, settled},
	open,
	genre,
	name,
) {
	await open.click();
	const kind = panel().locator('select[name=genreId]');
	await panel().locator('input[type=file]').waitFor({state: 'attached'});
	if (await kind.count()) {
		await kind.selectOption({label: genre});
	}
	await panel().locator('input[type=file]').setInputFiles(pdf(name));
	await settled();
	await button('Continue', panel()).last().click();
	await settled();
	await button('Continue', panel()).last().click();
	// The mark of a step that is done has this word in its name too.
	await panel().getByRole('button', {name: 'Complete', exact: true}).click();
	await settled();
	await page.getByText(name).first().waitFor();
}

/** The author finds what was asked for, and answers with a new file. */
export async function revise(journey, {genre}) {
	const {button, panel} = journey;
	await journey.logInAs('author');
	await openWork(journey, 'mySubmissions');
	await upload(
		journey,
		button('Upload revisions', panel()).first(),
		genre,
		'roots-2.pdf',
	);
}

/** Somebody who neither decides nor edits, but works on the files: adds one, and writes to the editor about it. */
export async function copyedit(journey, {genre}) {
	const {page, button, panel, settled, savePanel, write} = journey;
	await journey.logInAs('manager');
	await openWork(journey);
	await assign(journey, ['Copyeditor', 'copyeditor']);

	await journey.logInAs('copyeditor');
	await openWork(journey);
	await button('Upload/Select Files', panel()).last().click();
	await upload(journey, button('Upload File', panel()), genre, 'roots-3.pdf');
	await button('OK', panel()).click();
	await settled();

	await button('Add', panel()).first().click();
	await panel().locator('[name=title]').fill('Is it a rhizoid?');
	await panel()
		.getByLabel(/sectionEditor/)
		.check();
	await write('Message', 'Please look at page 2.', panel());
	await savePanel('Save');
	await page.getByText('Is it a rhizoid?').first().waitFor();
}

/** The editor sends it on, and somebody makes what readers get: `make` is the part of the application. */
export async function produce(journey, {tab, make}) {
	const {page, panel, settled} = journey;
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await page.getByText('Is it a rhizoid?').first().waitFor();
	await decide(journey, 'Send To Production');
	await assign(journey, ['Layout Editor', 'layoutEditor']);

	await journey.logInAs('layoutEditor');
	await openWork(journey);
	await panel().getByRole('link', {name: tab}).click();
	await settled();
	await make(journey);
}
