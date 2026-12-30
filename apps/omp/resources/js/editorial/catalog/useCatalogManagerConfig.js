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

	/** @param {boolean} isOrdering - Then nothing else can be changed */
	function getColumns({isOrdering}) {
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
						mark(
							t('catalog.featured'),
							({isFeatured}) => isFeatured,
							'featureToggle',
						),
						mark(
							t('catalog.manage.feature.newRelease'),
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
