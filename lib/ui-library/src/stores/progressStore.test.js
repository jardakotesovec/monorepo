import {beforeEach, describe, expect, test} from 'vitest';
import {createPinia, setActivePinia} from 'pinia';
import {useProgressStore} from './progressStore';

describe('progressStore', () => {
	beforeEach(() => setActivePinia(createPinia()));

	test('a screen is in progress until the last of its requests is answered', () => {
		const store = useProgressStore();
		store.fetchStarted('modal_1');
		store.fetchStarted('modal_1');
		expect(store.screensInProgress).toEqual(['modal_1']);

		store.fetchFinished('modal_1');
		expect(store.screensInProgress).toEqual(['modal_1']);

		store.fetchFinished('modal_1');
		expect(store.screensInProgress).toEqual([]);
	});

	test('the page is blocked until the last work is done, also if it fails', async () => {
		const store = useProgressStore();
		let finish;
		const work = store.block(
			() => new Promise((resolve) => (finish = resolve)),
		);
		await expect(
			store.block(() => Promise.reject(new Error('No answer'))),
		).rejects.toThrow('No answer');
		expect(store.isFullScreenSpinner).toBe(true);

		finish('answer');
		expect(await work).toBe('answer');
		expect(store.isFullScreenSpinner).toBe(false);
	});
});
