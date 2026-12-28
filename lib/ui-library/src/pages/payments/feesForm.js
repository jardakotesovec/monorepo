import {t} from '@/utils/i18n';

const FEES = ['publicationFee', 'purchaseIssueFee', 'purchaseArticleFee'];

/** What authors and readers pay for. An empty amount costs nothing. */
export function addFeeFields(form, {currency, isPaymentPossible}) {
	const {addGroup, addFieldHtml, addFieldOptions, addFieldText} = form;
	const description = currency
		? `${t('manager.subscriptionTypes.form.currency')}: ${currency}`
		: undefined;

	addGroup('authors', {
		label: t('manager.payment.authorFees'),
		description: t('manager.payment.authorFeesDescription'),
	});
	if (!isPaymentPossible) {
		addFieldHtml('notPossible', {
			groupId: 'authors',
			label: t('common.warning'),
			description: t('manager.payment.notConfigured'),
		});
	}
	addFieldText('publicationFee', {
		groupId: 'authors',
		label: t('manager.payment.options.publicationFee'),
		description,
		size: 'small',
	});

	addGroup('readers', {
		label: t('manager.payment.readerFees'),
		description: t('manager.payment.readerFeesDescription'),
	});
	addFieldText('purchaseIssueFee', {
		groupId: 'readers',
		label: t('manager.payment.options.purchaseIssueFee'),
		description,
		size: 'small',
	});
	addFieldText('purchaseArticleFee', {
		groupId: 'readers',
		label: t('manager.payment.options.purchaseArticleFee'),
		description,
		size: 'small',
	});
	addFieldOptions('restrictOnlyPdf', 'checkbox', {
		groupId: 'readers',
		label: t('manager.payment.options'),
		options: [{value: true, label: t('manager.payment.options.onlypdf')}],
	});
}

/** No fee is an empty field, not "0.00". */
export function toFeeValues(fees) {
	return Object.fromEntries(
		FEES.map((name) => [name, Number(fees[name]) ? fees[name] : '']),
	);
}

export function toFees({restrictOnlyPdf, ...values}) {
	return {
		restrictOnlyPdf,
		...Object.fromEntries(FEES.map((name) => [name, values[name] || 0])),
	};
}
