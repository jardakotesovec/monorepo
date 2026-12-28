import {useLocalize} from '@/composables/useLocalize';
import {languageLabel} from '@/managers/LanguageManager/languageLabel';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useSiteLanguageManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.enable'),
				component: 'ItemTableCellSwitch',
				props: {
					isOn: ({isEnabled}) => isEnabled,
					isDisabled: ({isPrimary}) => isPrimary,
					getLabel: ({name}) => `${t('common.enable')}: ${name}`,
					action: 'languageToggle',
				},
			},
			{
				header: t('grid.columns.locale'),
				props: {
					getText: (language) =>
						languageLabel(language) + (language.isComplete ? '' : ' *'),
				},
			},
			{
				header: t('grid.columns.locale.code'),
				props: {getText: ({locale}) => locale},
			},
			{
				header: t('locale.primary'),
				component: 'LanguageManagerCellChoice',
				props: {
					isOn: ({isPrimary}) => isPrimary,
					isDisabled: ({isEnabled}) => !isEnabled,
					getLabel: ({name}) => `${t('locale.primary')}: ${name}`,
					action: 'languageSetPrimary',
				},
			},
		];
	}

	function getItemActions({isPrimary}) {
		return isPrimary
			? []
			: [
					{
						label: t('grid.action.remove'),
						icon: 'Cancel',
						name: 'languageUninstall',
						isWarnable: true,
					},
				];
	}

	return {getColumns, getItemActions};
}
