import {expect, it, vi} from 'vitest';
import {reviewRelation} from './relationFields.js';

vi.mock('@/utils/i18n', () => ({
	t: (key, params) => [key, ...Object.values(params ?? {})].join(' '),
}));

it('describes the relation in one sentence, with a link to the article', () => {
	const describe = (relationStatus, vorDoi = null) =>
		reviewRelation({publication: {relationStatus, vorDoi}});

	expect(describe('published', 'https://doi.org/10.1234/moss')).toEqual({
		html: 'publication.publish.relationStatus.published https://doi.org/10.1234/moss',
	});
	expect(describe('published', "https://moss.org/?a=1&b='c").html).toContain(
		'https://moss.org/?a=1&amp;b=%27c',
	);
	expect(describe('published').lines).toEqual([
		'publication.relation.published',
	]);
	expect(describe('notPublished').lines).toEqual(['publication.relation.none']);
	expect(describe('unknown')).toEqual({});
});
