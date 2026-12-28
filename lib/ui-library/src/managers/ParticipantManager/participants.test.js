import {describe, expect, test} from 'vitest';
import {
	canEditParticipant,
	getDashboardPath,
	sortParticipants,
} from './participants.js';

const participant = (id, role, groupId = 1) => ({
	id,
	userGroup: {id: groupId, role},
});

describe('sortParticipants', () => {
	test('those who decide first, authors last', () => {
		const list = [
			participant(1, 'author'),
			participant(2, 'assistant'),
			participant(3, 'manager'),
			participant(4, 'sectionEditor'),
		];
		expect(sortParticipants(list).map(({id}) => id)).toEqual([3, 4, 2, 1]);
		expect(list[0].id).toBe(1);
	});
	test('groups of the same role stay together', () => {
		expect(
			sortParticipants([
				participant(1, 'assistant', 9),
				participant(2, 'assistant', 7),
				participant(3, 'assistant', 9),
			]).map(({id}) => id),
		).toEqual([2, 1, 3]);
	});
});

test('canEditParticipant', () => {
	const can = {changeRecommendOnly: false, changeMetadataAccess: false};
	expect(canEditParticipant({can})).toBe(false);
	expect(canEditParticipant({can: {...can, changeMetadataAccess: true}})).toBe(
		true,
	);
});

test('getDashboardPath', () => {
	expect(getDashboardPath(participant(1, 'author'))).toBe(
		'dashboard/mySubmissions',
	);
	expect(getDashboardPath(participant(1, 'assistant'))).toBe(
		'dashboard/editorial',
	);
});
