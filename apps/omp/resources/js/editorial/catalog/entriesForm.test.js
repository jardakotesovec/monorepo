import {beforeEach, expect, it, vi} from 'vitest';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';
import {publishBooks} from './entriesForm.js';

vi.mock('@/composables/useUrl', () => ({useUrl: vi.fn()}));
vi.mock('@/utils/i18n', () => ({
	t: (key, {label}) => `${label}:`,
	localize: ({en}) => en,
}));
vi.mock('@/utils/loadData.js', () => ({loadData: vi.fn()}));
vi.mock('@/utils/sendForm.js', () => ({sendForm: vi.fn()}));

beforeEach(() => {
	vi.resetAllMocks();
	loadData.mockImplementation(async (path) => ({
		title: {en: path},
		currentPublication: {
			id: 7,
			status: path === 'submissions/3' ? 'published' : 'queued',
		},
	}));
});

it('publishes every book, and says why one of them is not ready', async () => {
	sendForm.mockImplementation(async (path) =>
		path.startsWith('submissions/1/')
			? {validationError: {errors: {title: ['No title.'], files: ['No file.']}}}
			: {data: {}},
	);

	const {data, validationError} = await publishBooks({
		submissionIds: [1, 2, 3],
	});

	expect(sendForm.mock.calls.map(([path]) => path)).toEqual([
		'submissions/1/publications/7/publish',
		'submissions/2/publications/7/publish',
	]);
	expect(data).toBeNull();
	expect(validationError.errors.submissionIds).toEqual([
		'submissions/1: No title. No file.',
	]);
});

it('is done when all are online', async () => {
	sendForm.mockResolvedValue({data: {}});

	expect(await publishBooks({submissionIds: [1, 3]})).toEqual({data: {}});
});
