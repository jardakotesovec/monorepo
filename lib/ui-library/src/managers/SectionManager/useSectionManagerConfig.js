import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useSectionManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.title'),
				props: {getText: (section) => localize(section.title)},
			},
			{
				header: t('user.role.editors'),
				props: {
					getText: ({editors}) =>
						[...new Set((editors ?? []).map(({name}) => name))].join(
							t('common.commaListSeparator'),
						) || t('common.none'),
				},
			},
			{
				header: t('common.inactive'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isInactive}) => isInactive,
					isDisabled: ({can}) => !can.update,
					getLabel: ({title}) => `${t('common.inactive')}: ${localize(title)}`,
					action: 'sectionToggle',
				},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'sectionEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'sectionDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
