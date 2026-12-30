import {useLocalize} from '@/composables/useLocalize';
import {toCategoryOptions} from '@/pages/workflow/publication/categoryOptions.js';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useSeriesManagerConfig() {
	const {t, localize} = useLocalize();
	const listOf = (names) =>
		names.join(t('common.commaListSeparator')) || t('common.none');

	/** @param {Array} categories - All of the press, as the API gives them */
	function getColumns({categories}) {
		const {options} = toCategoryOptions(categories, localize);

		return [
			{header: t('common.title'), props: {getText: ({fullTitle}) => fullTitle}},
			{
				header: t('grid.category.categories'),
				props: {
					getText: ({categoryIds}) =>
						listOf(
							options
								.filter(({value}) => categoryIds.includes(value))
								.map(({label}) => label),
						),
				},
			},
			{
				header: t('user.role.editors'),
				props: {
					getText: ({editors}) =>
						listOf([...new Set((editors ?? []).map(({name}) => name))]),
				},
			},
			{
				header: t('common.inactive'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isInactive}) => isInactive,
					isDisabled: ({can}) => !can.update,
					getLabel: ({fullTitle}) => `${t('common.inactive')}: ${fullTitle}`,
					action: 'seriesToggle',
				},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'seriesEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'seriesDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
