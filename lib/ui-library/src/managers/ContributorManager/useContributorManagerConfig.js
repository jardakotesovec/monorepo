import {useLocalize} from '@/composables/useLocalize';

/** What plugins can change with useExtender(): the columns and actions of the table. */
export function useContributorManagerConfig() {
	const {t} = useLocalize();

	function getColumns({publication, isOrdering}) {
		return [
			{
				header: t('author.users.contributor.name'),
				component: 'ContributorManagerCellName',
			},
			!isOrdering && {
				header: t('author.users.contributor.principalContact'),
				headerSrOnly: true,
				component: 'ContributorManagerCellContact',
				props: {canUpdate: publication.can.update},
			},
		].filter(Boolean);
	}

	/** An ORCID iD comes from its owner: the contributor is asked by email to confirm it. */
	function getOrcidActions({contributor, features}) {
		if (!features.orcid) {
			return [];
		}
		if (contributor.orcid) {
			return [
				{
					label: t('orcid.field.deleteOrcidModal.title'),
					icon: 'Cancel',
					name: 'contributorOrcidDelete',
					isWarnable: true,
				},
			];
		}
		return contributor.type === 'person' && contributor.email
			? [
					{
						label: contributor.orcidVerificationRequested
							? t('orcid.field.verification.resendRequest')
							: t('orcid.field.authorEmailModal.title'),
						icon: 'Orcid',
						name: 'contributorOrcidRequest',
					},
				]
			: [];
	}

	function getItemActions({contributor, publication, features}) {
		if (!publication.can.update) {
			return [];
		}
		return [
			{label: t('common.edit'), icon: 'Edit', name: 'contributorEdit'},
			...getOrcidActions({contributor, features}),
			{
				label: t('common.delete'),
				icon: 'Cancel',
				name: 'contributorDelete',
				isWarnable: true,
			},
		];
	}

	return {getColumns, getItemActions};
}
