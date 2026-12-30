/** For PkpItemTable */
export function getGrantColumns() {
	const {t} = pkp.modules.useLocalize.useLocalize();
	const {formatShortDate} = pkp.modules.useDate.useDate();
	const date = (name) => ({
		header: t(`plugins.funding.grant.${name}`),
		props: {getText: (grant) => grant[name] && formatShortDate(grant[name])},
	});

	return [
		{
			header: t('plugins.funding.grant.funder'),
			props: {getText: ({funder}) => funder},
		},
		{
			header: t('plugins.funding.grant.number'),
			props: {getText: ({number}) => number},
		},
		date('reportDueDate'),
		date('reportDate'),
		{
			header: t('plugins.funding.grant.confirmed'),
			props: {
				getText: ({isConfirmed}) => t(isConfirmed ? 'common.yes' : 'common.no'),
			},
		},
	];
}
