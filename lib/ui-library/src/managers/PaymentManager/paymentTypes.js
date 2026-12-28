import {t} from '@/utils/i18n';

export function getPaymentTypeLabel(type) {
	return {
		membership: t('payment.type.membership'),
		renewSubscription: t('payment.type.renewSubscription'),
		purchaseArticle: t('payment.type.purchaseArticle'),
		donation: t('payment.type.donation'),
		submission: t('payment.type.submission'),
		fastTrack: t('payment.type.fastTrack'),
		publication: t('payment.type.publication'),
		purchaseSubscription: t('payment.type.subscription'),
		purchaseIssue: t('payment.type.purchaseIssue'),
		gift: t('payment.type.gift'),
	}[type];
}

/** What one can still pay for; the others are only in the history of older journals. */
export function getPaymentTypeOptions() {
	return [
		'publication',
		'purchaseArticle',
		'purchaseIssue',
		'purchaseSubscription',
		'renewSubscription',
	].map((value) => ({value, label: getPaymentTypeLabel(value)}));
}
