import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useCatalogManagerConfig() {
	const {t, localize} = useLocalize();

	const mark = (header, isOn, action) => ({
		header,
		component: 'ItemTableCellSwitch',
		props: {
			isOn,
			getLabel: ({title}) => `${header}: ${localize(title)}`,
			action,
		},
	});

	/** What a book is marked for: the whole catalog, or one series or category of it */
	const headersOfMarks = {
		catalog: [
			t('catalog.manage.featured'),
			t('catalog.manage.feature.newRelease'),
		],
		series: [
			t('catalog.manage.seriesFeatured'),
			t('catalog.manage.feature.seriesNewRelease'),
		],
		category: [
			t('catalog.manage.categoryFeatured'),
			t('catalog.manage.feature.categoryNewRelease'),
		],
	};

	/**
	 * @param {boolean} isOrdering - Then nothing else can be changed
	 * @param {'catalog'|'series'|'category'} place - What the books are marked for
	 */
	function getColumns({isOrdering, place = 'catalog'}) {
		const [featured, newRelease] = headersOfMarks[place];

		return [
			{
				header: t('common.title'),
				component: 'CatalogCellTitle',
			},
			{
				header: t('series.series'),
				props: {getText: ({section}) => section?.title},
			},
			{
				header: t('catalog.published'),
				props: {getText: ({publicationDate}) => publicationDate},
			},
			...(isOrdering
				? []
				: [
						mark(featured, ({isFeatured}) => isFeatured, 'featureToggle'),
						mark(
							newRelease,
							({isNewRelease}) => isNewRelease,
							'newReleaseToggle',
						),
					]),
		];
	}

	function getItemActions() {
		return [
			{
				label: t('submission.catalogEntry.viewSubmission'),
				name: 'submissionOpen',
			},
			{label: t('catalog.manage.viewEntry'), name: 'entryOpen'},
		];
	}

	return {getColumns, getItemActions};
}
