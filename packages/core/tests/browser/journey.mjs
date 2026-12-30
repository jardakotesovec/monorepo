/**
 * Goes through the whole application in a browser, as everybody who works in it: opens what a manager and each other role
 * has in the menu, saves the settings, brings a work from the author through all stages to its readers, and administers
 * the site. The same for each application: what only one of them has is in its tests/browser/steps.mjs. Started by run.sh.
 *
 * journey.mjs <address> '<what seed.php printed>'
 *
 * ONLY names the steps to take, such as ONLY=manage,read. Some need what those before them have done.
 */
import fs from 'node:fs';
import path from 'node:path';
import {startJourney} from './browser.mjs';
import {administer} from './steps/administrator.mjs';
import {addFrench, readInFrench, workInFrench} from './steps/languages.mjs';
import {
	manage,
	openTheEmails,
	openTheWorkflow,
	publishTheFirst,
	read,
} from './steps/manager.mjs';
import {openTheMenuOfEachRole} from './steps/roles.mjs';

const [base, seed] = process.argv.slice(2);

/** `steps` after the first work is online */
const ownFile = path.resolve('tests/browser/steps.mjs');
const own = fs.existsSync(ownFile) ? await import(ownFile) : {};

const steps = [
	manage,
	openTheEmails,
	openTheWorkflow,
	publishTheFirst,
	...(own.steps ?? []),
	read,
	openTheMenuOfEachRole,
	addFrench,
	workInFrench,
	readInFrench,
	administer,
];
const only = process.env.ONLY?.split(',');

const journey = await startJourney(base, JSON.parse(seed));
const {page, problems, opened, report} = journey;
for (const step of steps.filter(({name}) => !only || only.includes(name))) {
	const start = Date.now();
	try {
		await step(journey);
	} catch (error) {
		report(
			`${step.name} stops: ${error.message.split('\n').slice(0, 4).join(' ')}`,
		);
		if (process.env.SHOTS) {
			await page.screenshot({
				path: `${process.env.SHOTS}/${step.name}.png`,
			});
		}
	}
	console.log(`${step.name}: ${Math.round((Date.now() - start) / 1000)} s`);
}
await journey.close();

console.log(`${opened.count} pages and tabs, ${problems.size} problems`);
problems.forEach((problem) => console.log(`  ${problem}`));
process.exit(problems.size ? 1 : 0);
