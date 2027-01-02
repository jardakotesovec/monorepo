import {expect, it, vi} from 'vitest';
import {useCatalogManagerConfig} from './useCatalogManagerConfig.js';

vi.mock('@/composables/useLocalize', () => ({
	useLocalize: () => ({t: (key) => key}),
}));

const headersOf = (args) =>
	useCatalogManagerConfig()
		.getColumns({isOrdering: false, ...args})
		.slice(-2)
		.map(({header}) => header);

it('says above the columns what a book is marked for', () => {
	expect(headersOf({place: 'catalog'})).toEqual([
		'catalog.manage.featured',
		'catalog.manage.feature.newRelease',
	]);
	expect(headersOf({place: 'series'})).toEqual([
		'catalog.manage.seriesFeatured',
		'catalog.manage.feature.seriesNewRelease',
	]);
	expect(headersOf({place: 'category'})).toEqual([
		'catalog.manage.categoryFeatured',
		'catalog.manage.feature.categoryNewRelease',
	]);
});
