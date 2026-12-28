import {useLocalize} from '@/composables/useLocalize';
import {getLanguageName} from '@/utils/languages';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useIssueGalleyManagerConfig() {
	const {t} = useLocalize();

	function getColumns({issue, path}) {
		return [
			{
				header: t('submission.layout.galleyLabel'),
				component: 'IssueGalleyManagerCellName',
				props: {path},
			},
			{
				header: t('common.language'),
				props: {getText: ({locale}) => getLanguageName(locale)},
			},
			issue.requirements.galleyPublisherId && {
				header: t('submission.publisherId'),
				props: {getText: ({publisherId}) => publisherId ?? ''},
			},
		].filter(Boolean);
	}

	function getItemActions({issue}) {
		return issue.can.update
			? [
					{label: t('common.edit'), icon: 'Edit', name: 'issueGalleyEdit'},
					{
						label: t('common.delete'),
						icon: 'Cancel',
						name: 'issueGalleyDelete',
						isWarnable: true,
					},
				]
			: [];
	}

	return {getColumns, getItemActions};
}
