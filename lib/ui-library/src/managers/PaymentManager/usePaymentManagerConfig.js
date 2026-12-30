import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {getPaymentTypeLabel, getPaymentTypeOptions} from './paymentTypes.js';

/** What plugins can change with useExtender(): the filters, columns and actions of the table. */
export function usePaymentManagerConfig() {
	const {t} = useLocalize();
	const {formatShortDate, formatShortDateTime} = useDate();

	/** See useSelectFilters() */
	function getFilters() {
		const options = getPaymentTypeOptions();
		return options.length > 1
			? [
					{
						name: 'types',
						isList: true,
						label: t('manager.payment.paymentType'),
						allLabel: t('common.all'),
						options,
					},
				]
			: [];
	}

	function getColumns({isOpen}) {
		return [
			{
				header: t('common.name'),
				props: {getText: ({user}) => user?.name ?? ''},
			},
			{
				header: t('manager.payment.paymentType'),
				props: {getText: ({type}) => getPaymentTypeLabel(type)},
			},
			{
				header: t('manager.payment.item'),
				props: {getText: ({item}) => item.name},
			},
			{
				header: t('manager.payment.amount'),
				props: {
					getText: ({amount, currency, isWaiver}) =>
						isWaiver
							? t('payment.waived')
							: [amount, currency].filter(Boolean).join(' '),
				},
			},
			...(isOpen
				? [
						{
							header: t('common.dateRequested'),
							props: {
								getText: ({createdAt}) => formatShortDate(createdAt),
								noWrap: true,
							},
						},
						{
							header: t('manager.payment.announced'),
							props: {
								getText: ({announcedAt}) =>
									announcedAt ? formatShortDate(announcedAt) : '',
								noWrap: true,
							},
						},
					]
				: [
						{
							header: t('manager.payment.timestamp'),
							props: {getText: ({paidAt}) => formatShortDateTime(paidAt)},
						},
					]),
		];
	}

	function getItemActions(payment, {isOpen}) {
		return isOpen
			? [
					{
						label: t('manager.payment.confirm'),
						icon: 'Complete',
						name: 'paymentConfirm',
					},
					{
						label: t('common.delete'),
						icon: 'Cancel',
						name: 'paymentDelete',
						isWarnable: true,
					},
				]
			: [
					{
						label: t('manager.payment.details'),
						icon: 'View',
						name: 'paymentView',
					},
				];
	}

	return {getFilters, getColumns, getItemActions};
}
