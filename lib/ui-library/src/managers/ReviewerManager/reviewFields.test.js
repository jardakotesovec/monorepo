import {describe, expect, test} from 'vitest';
import {
	getAnswerTexts,
	lacksAnswer,
	toReviewFieldErrors,
	toReviewRequest,
} from './reviewFields';

describe('toReviewRequest', () => {
	test('collects the answers by the ids of the questions', () => {
		expect(
			toReviewRequest({
				answer12: 'Yes',
				answer13: [0, 2],
				answer14: '',
				answer15: 0,
				recommendationId: 4,
			}),
		).toEqual({
			recommendationId: 4,
			answers: {12: 'Yes', 13: [0, 2], 14: null, 15: 0},
		});
	});

	test('has no answers without a form', () => {
		expect(toReviewRequest({commentForAuthor: 'Good'})).toEqual({
			commentForAuthor: 'Good',
		});
	});
});

describe('toReviewFieldErrors', () => {
	test('names the fields of the questions', () => {
		expect(
			toReviewFieldErrors({
				detail: 'Wrong',
				errors: {'answers.12': ['a'], 'answers.13.0': ['b'], other: ['c']},
			}),
		).toEqual({
			detail: 'Wrong',
			errors: {answer12: ['a'], answer13: ['b'], other: ['c']},
		});
	});

	test('leaves out nothing if there is nothing wrong', () => {
		expect(toReviewFieldErrors(null)).toBeNull();
	});
});

describe('getAnswerTexts', () => {
	const options = [
		{value: 0, label: {en: 'Low'}},
		{value: 1, label: {en: 'High'}},
	];
	const localize = ({en}) => en;

	test('names the first option too, whose value is 0', () => {
		expect(
			getAnswerTexts({type: 'dropdown', options, answer: 0}, localize),
		).toEqual(['Low']);
	});

	test('names all that are checked', () => {
		expect(
			getAnswerTexts({type: 'checkboxes', options, answer: [1, 0]}, localize),
		).toEqual(['Low', 'High']);
	});

	test('is empty without an answer', () => {
		expect(getAnswerTexts({type: 'text', answer: null}, localize)).toEqual([]);
	});
});

describe('lacksAnswer', () => {
	const form = (answer, isRequired = true) => ({
		questions: [{isRequired, answer}],
	});

	test('is about required questions only', () => {
		expect(lacksAnswer(form(null))).toBe(true);
		expect(lacksAnswer(form([]))).toBe(true);
		expect(lacksAnswer(form(0))).toBe(false);
		expect(lacksAnswer(form(null, false))).toBe(false);
		expect(lacksAnswer(null)).toBe(false);
	});
});
