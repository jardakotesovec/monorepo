import {describe, expect, it} from 'vitest';
import {canBeMinor, getSignificance} from './versionNumbers.js';

const versions = [
	{versionStage: 'authorOriginal', isMinor: false},
	{versionStage: 'versionOfRecord', isMinor: false},
	{versionStage: 'versionOfRecord', isMinor: true},
];

describe('versionNumbers', () => {
	it('offers a minor revision only of what there is', () => {
		expect(canBeMinor(versions, 'authorOriginal')).toBe(false);
		expect(canBeMinor(versions, 'versionOfRecord')).toBe(true);
		expect(canBeMinor(versions, null)).toBe(false);
	});

	it('keeps what was wanted as far as the stage allows it', () => {
		expect(getSignificance(versions, 'versionOfRecord', true)).toBe('minor');
		expect(getSignificance(versions, 'versionOfRecord', false)).toBe('major');
		expect(getSignificance(versions, 'authorOriginal', true)).toBe('major');
		expect(getSignificance(versions, null, true)).toBeNull();
	});
});
