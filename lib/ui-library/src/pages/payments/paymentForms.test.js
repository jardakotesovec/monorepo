import {describe, expect, test} from 'vitest';
import {toFees, toFeeValues} from './feesForm.js';
import {toPolicies, toPolicyValues} from './subscriptionPoliciesForm.js';

describe('fees', () => {
	test('no fee is an empty field', () => {
		expect(
			toFeeValues({
				publicationFee: '0.00',
				purchaseIssueFee: '40.00',
				purchaseArticleFee: null,
			}),
		).toEqual({
			publicationFee: '',
			purchaseIssueFee: '40.00',
			purchaseArticleFee: '',
		});
	});

	test('an empty field is no fee', () => {
		expect(
			toFees({
				publicationFee: '',
				purchaseIssueFee: '40',
				purchaseArticleFee: 'x',
				restrictOnlyPdf: true,
			}),
		).toEqual({
			publicationFee: 0,
			purchaseIssueFee: '40',
			purchaseArticleFee: 'x',
			restrictOnlyPdf: true,
		});
	});
});

test('the notifications are one list of boxes', () => {
	const {onlinePaymentNotifications} = toPolicyValues({
		enableSubscriptionOnlinePaymentNotificationRenewIndividual: true,
		enableSubscriptionOnlinePaymentNotificationPurchaseIndividual: false,
	});

	expect(onlinePaymentNotifications).toEqual([
		'enableSubscriptionOnlinePaymentNotificationRenewIndividual',
	]);
	expect(
		toPolicies({onlinePaymentNotifications, subscriptionName: 'Sue'}),
	).toEqual({
		subscriptionName: 'Sue',
		enableSubscriptionOnlinePaymentNotificationPurchaseIndividual: false,
		enableSubscriptionOnlinePaymentNotificationPurchaseInstitutional: false,
		enableSubscriptionOnlinePaymentNotificationRenewIndividual: true,
		enableSubscriptionOnlinePaymentNotificationRenewInstitutional: false,
	});
});
