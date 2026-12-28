import {t} from '@/utils/i18n';

export function getStatusLabel(status) {
	return {
		active: t('subscriptions.status.active'),
		needsInformation: t('subscriptions.status.needsInformation'),
		needsApproval: t('subscriptions.status.needsApproval'),
		awaitingManualPayment: t('subscriptions.status.awaitingManualPayment'),
		awaitingOnlinePayment: t('subscriptions.status.awaitingOnlinePayment'),
		other: t('subscriptions.status.other'),
	}[status];
}

export function getStatusOptions() {
	return [
		'active',
		'needsInformation',
		'needsApproval',
		'awaitingManualPayment',
		'awaitingOnlinePayment',
		'other',
	].map((value) => ({value, label: getStatusLabel(value)}));
}
