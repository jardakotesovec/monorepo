import {expect, test} from 'vitest';
import {getSubmissionDetails} from './submissionDetails';

const texts = {t: (key) => key, localize: (texts) => texts?.en ?? ''};

const submission = {
	title: 'Moss',
	section: {en: 'Articles'},
	abstract: {en: '<p>About moss</p>'},
	keywords: {en: [{name: 'moss'}, {name: 'stones'}]},
	subjects: {},
	disciplines: {},
	authors: null,
	fundingStatement: null,
	supportingAgencies: null,
	dataAvailability: null,
	dataCitations: null,
};

test('says nothing about what the reviewer must not know', () => {
	expect(
		getSubmissionDetails(submission, texts).map(({label}) => label),
	).toEqual([
		'common.title',
		'section.section',
		'common.abstract',
		'common.keywords',
	]);
});

test('names authors in an open review', () => {
	const details = getSubmissionDetails(
		{...submission, authors: ['Ana Silva']},
		texts,
	);

	expect(details).toContainEqual({
		label: 'submission.authors',
		text: 'Ana Silva',
	});
});
