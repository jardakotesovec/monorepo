import {describe, expect, test, vi} from 'vitest';
import {toFormProblem, toRun} from './toolForm.js';

vi.mock('./FieldToolChoices.vue', () => ({default: {}}));

const validate = {name: 'validate', type: 'boolean', options: []};

describe('toRun', () => {
	test('an import has a file', () => {
		expect(
			toRun({name: 'import', options: [], values: {}}, {file: {uploadId: 'a'}}),
		).toEqual({operation: 'import', uploadId: 'a'});
	});

	test('an export has what is chosen, and how', () => {
		const operation = {
			name: 'articles',
			options: [validate],
			values: {validate: true},
		};

		expect(
			toRun(operation, {choice: {all: false, ids: [3, 4]}, validate: false}),
		).toEqual({
			operation: 'articles',
			ids: [3, 4],
			options: {validate: false},
		});
	});

	test('or everything', () => {
		expect(
			toRun(
				{name: 'users', options: [], values: {}},
				{choice: {all: true, ids: [3]}},
			),
		).toEqual({operation: 'users', all: true});
	});
});

test('messages stand at the fields', () => {
	expect(toFormProblem(null)).toBe(null);
	expect(
		toFormProblem({
			errors: {
				ids: ['Choose something.'],
				'ids.0': ['Choose something.'],
				uploadId: ['No file.'],
				'options.validate': ['Wrong.'],
			},
		}).errors,
	).toEqual({
		choice: ['Choose something.'],
		file: ['No file.'],
		validate: ['Wrong.'],
	});
});
