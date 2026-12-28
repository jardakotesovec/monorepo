import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useCitationManagerConfig() {
	const {t} = useLocalize();

	function getColumns() {
		return [
			{
				header: t('submission.citations.structured.label.citation'),
				component: 'CitationManagerCellCitation',
			},
		];
	}

	function getItemActions({citation, publication, features}) {
		if (!publication.can.update) {
			return [];
		}
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'citationEdit'},
			// What is known already may have been corrected by hand.
			...(features.citationLookup &&
			(!citation.isStructured || citation.processingStatus === 'failed')
				? [
						{
							label: t('admin.citation.reprocess'),
							icon: 'Add',
							name: 'citationReprocess',
						},
					]
				: []),
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'citationDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
