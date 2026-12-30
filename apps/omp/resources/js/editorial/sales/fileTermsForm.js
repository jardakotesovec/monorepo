import {t} from '@/utils/i18n';
import {sendForm} from '@/utils/sendForm.js';

/** What the list of files says about the terms of one: free, its price, or that nobody can have it. */
export function describeTerms({salesType, price, currency}) {
	if (salesType === 'directSales') {
		return [price, currency].filter(Boolean).join(' ');
	}
	return salesType === 'openAccess'
		? t('payment.directSales.openAccess')
		: t('payment.directSales.notAvailable');
}

/** On which terms readers get a file. `canSell` says whether they could pay for it. */
export function buildFileTermsForm(form, {path, terms, canSell}) {
	form.initEmptyForm('publicationFormatFileTerms', {
		customSubmit: ({salesType, price}) =>
			sendForm(path, 'PUT', {salesType, price: price || null}),
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldOptions('salesType', 'radio', {
		label: t('payment.directSales'),
		description: t('payment.directSales.price.description'),
		options: [
			{value: 'openAccess', label: t('payment.directSales.openAccess')},
			{value: 'directSales', label: t('payment.directSales.directSales')},
			{value: 'notAvailable', label: t('payment.directSales.notAvailable')},
		],
		isRequired: true,
		value: terms.salesType,
	});
	form.addFieldText('price', {
		label: terms.currency
			? t('payment.directSales.priceCurrency', {currency: terms.currency})
			: t('payment.directSales.price'),
		description: canSell
			? t('payment.directSales.numericOnly')
			: t('payment.directSales.notPossible'),
		showWhen: ['salesType', 'directSales'],
		isRequired: ['salesType', ['directSales']],
		size: 'small',
		value: terms.price ?? '',
	});
}
