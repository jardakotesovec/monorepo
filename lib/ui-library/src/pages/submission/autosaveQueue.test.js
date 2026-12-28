import {afterEach, beforeEach, describe, expect, it, vi} from 'vitest';
import {createAutosaveQueue} from './autosaveQueue.js';

describe('autosaveQueue', () => {
	let stored, statuses, sent, answers, queue;

	beforeEach(() => {
		vi.useFakeTimers();
		[stored, statuses, sent, answers] = [null, [], [], []];
		queue = createAutosaveQueue({
			send: async (target, body) => {
				sent.push([target, body]);
				return answers.shift() ?? {outcome: 'saved'};
			},
			storage: {
				write: ({changes}) => (stored = structuredClone(changes)),
				clear: () => (stored = null),
			},
			onStatus: (status) => statuses.push(status),
		});
	});
	afterEach(() => vi.useRealTimers());

	it('sends changes together after a while, and keeps them until then', async () => {
		queue.add('publication', {title: {en: 'S'}});
		queue.add('publication', {title: {en: 'Seals'}, abstract: {en: 'A'}});
		expect(sent).toEqual([]);
		expect(stored).toEqual({
			publication: {title: {en: 'Seals'}, abstract: {en: 'A'}},
		});

		await vi.advanceTimersByTimeAsync(2000);
		expect(sent).toEqual([
			['publication', {title: {en: 'Seals'}, abstract: {en: 'A'}}],
		]);
		expect(stored).toBeNull();
		expect(statuses).toEqual(['saving', 'saved']);
		expect(queue.hasWaiting()).toBe(false);
	});

	it('keeps what is on its way until it has arrived', async () => {
		let arrive;
		answers = [new Promise((resolve) => (arrive = resolve))];
		queue.add('publication', {title: {en: 'Seals'}});
		const flushed = queue.flush();
		queue.add('submission', {commentsForTheEditors: 'Hi'});
		expect(stored).toEqual({
			publication: {title: {en: 'Seals'}},
			submission: {commentsForTheEditors: 'Hi'},
		});

		arrive({outcome: 'saved'});
		await flushed;
		expect(stored).toBeNull();
	});

	it('tries again when the server did not answer', async () => {
		answers = [{outcome: 'failed'}, {outcome: 'failed'}];
		queue.add('submission', {commentsForTheEditors: 'Hi'});
		expect(await queue.flush()).toBe(false);
		expect(stored).toEqual({submission: {commentsForTheEditors: 'Hi'}});

		queue.add('submission', {commentsForTheEditors: 'Hello'});
		await vi.advanceTimersByTimeAsync(4000);
		expect(statuses.at(-1)).toBe('failed');
		await vi.advanceTimersByTimeAsync(4000);
		expect(sent).toHaveLength(2);
		await vi.advanceTimersByTimeAsync(4000);
		expect(sent.at(-1)).toEqual([
			'submission',
			{commentsForTheEditors: 'Hello'},
		]);
		expect(statuses.at(-1)).toBe('saved');
		expect(stored).toBeNull();
	});

	it('does not repeat what is forbidden until something else changes', async () => {
		answers = [{outcome: 'forbidden'}];
		queue.add('publication', {title: {en: 'Seals'}});
		expect(await queue.flush()).toBe(false);
		expect(statuses.at(-1)).toBe('forbidden');
		await vi.advanceTimersByTimeAsync(60000);
		expect(sent).toHaveLength(1);
		expect(stored).toEqual({publication: {title: {en: 'Seals'}}});

		queue.add('publication', {abstract: {en: 'A'}});
		await vi.advanceTimersByTimeAsync(2000);
		expect(sent.at(-1)[1]).toEqual({title: {en: 'Seals'}, abstract: {en: 'A'}});
		expect(stored).toBeNull();
	});

	it('saves the rest when one value is refused', async () => {
		answers = [{outcome: 'refused', names: ['pages']}];
		queue.add('publication', {pages: 'x', title: {en: 'Seals'}});
		expect(await queue.flush()).toBe(true);
		expect(sent.at(-1)).toEqual(['publication', {title: {en: 'Seals'}}]);
		expect(stored).toBeNull();
	});

	it('gives up what is refused as a whole', async () => {
		answers = [{outcome: 'refused', names: []}];
		queue.add('publication', {pages: 'x'});
		expect(await queue.flush()).toBe(true);
		expect(sent).toHaveLength(1);
		expect(statuses).toEqual(['saving', 'idle']);
	});
});
