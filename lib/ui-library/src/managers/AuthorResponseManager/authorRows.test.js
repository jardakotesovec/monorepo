import {describe, expect, test} from 'vitest';
import {getAuthorRows, hasNoAuthors} from './authorRows.js';

const john = {id: 5, name: 'John Woods'};
const mary = {id: 6, name: 'Mary Hill'};
const answerOf = ({id, name}) => ({submittedById: id, submittedBy: name});

describe('getAuthorRows', () => {
	test('those who would be asked, also before there is an answer', () => {
		expect(getAuthorRows({authors: [john, mary]}, null)).toEqual([john, mary]);
		expect(getAuthorRows({authors: [john, mary]}, answerOf(john))).toEqual([
			john,
			mary,
		]);
	});
	test('whoever has answered stays, as the last one', () => {
		expect(getAuthorRows({authors: [mary]}, answerOf(john))).toEqual([
			mary,
			john,
		]);
		expect(getAuthorRows({authors: []}, answerOf(john))).toEqual([john]);
	});
	test('nobody if the authors are hidden from the user', () => {
		expect(getAuthorRows({authors: null}, null)).toEqual([]);
	});
});

describe('hasNoAuthors', () => {
	test('only if it is known that nobody can be asked', () => {
		expect(hasNoAuthors({authors: [], submittedAt: null})).toBe(true);
		expect(hasNoAuthors({authors: [john], submittedAt: null})).toBe(false);
		expect(hasNoAuthors({authors: null, submittedAt: null})).toBe(false);
	});
	test('not while the answer of somebody who has left is loaded', () => {
		expect(
			hasNoAuthors({authors: [], submittedAt: '2024-02-17T09:00:00+00:00'}),
		).toBe(false);
	});
});
