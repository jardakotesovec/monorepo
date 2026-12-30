/** What the journey through a journal does besides, see journey.mjs of the core: an article comes from its author through one review to its readers. */
import {
	assign,
	copyedit,
	decide,
	openWork,
	produce,
	revise,
	submit,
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
import {addGalley} from '../../vendor/pkp/galleys/tests/browser/addGalley.mjs';

const genre = 'Article Text';

async function submitArticle(journey) {
	await submit(journey, {genre});
	await journey.logInAs('manager');
	await openWork(journey);
	await assign(journey, ['Section editor', 'sectionEditor']);
	await assign(journey, ['Guest editor', 'guestEditor'], true);
}

async function reviewArticle(journey) {
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Send for Review');
	await review(journey, {
		reviewer: 'externalReviewer',
		guidelines: 'Be fair to the moss.',
	});
	await readReview(journey, 'sectionEditor');
	await recommend(journey, 'guestEditor', 'Recommend Accept');
}

async function reviseArticle(journey) {
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Request Revisions', /will not be subject/);
	await revise(journey, {genre});
	await journey.logInAs('sectionEditor');
	await openWork(journey);
	await decide(journey, 'Accept Submission');
	await copyedit(journey, {genre});
}

const produceArticle = (journey) =>
	produce(journey, {
		tab: 'Galleys',
		make: () => addGalley(journey, genre),
	});

export const steps = [
	submitArticle,
	reviewArticle,
	reviseArticle,
	produceArticle,
	publishWork,
	readWork,
];
