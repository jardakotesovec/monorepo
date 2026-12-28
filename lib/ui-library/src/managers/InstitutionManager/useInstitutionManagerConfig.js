import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useInstitutionManagerConfig() {
	const {t, localize} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('common.name'),
				props: {getText: ({name}) => localize(name)},
			},
			{
				header: t('manager.institutions.form.ipRanges'),
				props: {
					getText: ({ipRanges}) =>
						ipRanges.join(t('common.commaListSeparator')),
				},
			},
			{
				header: t('manager.institutions.form.ror'),
				props: {getText: ({ror}) => ror ?? ''},
			},
		];
	}

	function getItemActions({can}) {
		return [
			can.update && {
				label: t('common.edit'),
				icon: 'Edit',
				name: 'institutionEdit',
			},
			can.delete && {
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'institutionDelete',
				isWarnable: true,
			},
		].filter(Boolean);
	}

	return {getColumns, getItemActions};
}
