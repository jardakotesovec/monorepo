import {TEXT_EDITOR} from '@/components/Form/editors';
import {getMonthsLabel} from '@/managers/SubscriptionTypeManager/subscriptionTypes.js';
import {t} from '@/utils/i18n';

const ONLINE_PAYMENT_NOTIFICATIONS = [
	'enableSubscriptionOnlinePaymentNotificationPurchaseIndividual',
	'enableSubscriptionOnlinePaymentNotificationPurchaseInstitutional',
	'enableSubscriptionOnlinePaymentNotificationRenewIndividual',
	'enableSubscriptionOnlinePaymentNotificationRenewInstitutional',
];

/** How long before or after the end the reminders are sent. The API allows as many. */
const MAX_MONTHS = 12;
const MAX_WEEKS = 3;

/** Whom subscribers can ask, and what happens when a subscription ends */
export function addSubscriptionPolicyFields(form, {isPaymentPossible}) {
	const {
		addGroup,
		addFieldOptions,
		addFieldRichTextArea,
		addFieldSelect,
		addFieldText,
		addFieldTextArea,
	} = form;

	addGroup('contact', {
		label: t('manager.subscriptionPolicies.subscriptionContact'),
		description: t(
			'manager.subscriptionPolicies.subscriptionContactDescription',
		),
	});
	addFieldText('subscriptionName', {
		groupId: 'contact',
		label: t('user.name'),
		isRequired: true,
	});
	addFieldText('subscriptionEmail', {
		groupId: 'contact',
		label: t('user.email'),
		inputType: 'email',
		isRequired: true,
	});
	addFieldText('subscriptionPhone', {
		groupId: 'contact',
		label: t('user.phone'),
		inputType: 'tel',
	});
	addFieldTextArea('subscriptionMailingAddress', {
		groupId: 'contact',
		label: t('common.mailingAddress'),
		size: 'small',
		isRequired: true,
	});

	addGroup('information', {
		label: t('manager.subscriptionPolicies.subscriptionAdditionalInformation'),
		description: t(
			'manager.subscriptionPolicies.subscriptionAdditionalInformationDescription',
		),
	});
	addFieldRichTextArea('subscriptionAdditionalInformation', {
		groupId: 'information',
		label: t('manager.subscriptionPolicies.subscriptionAdditionalInformation'),
		...TEXT_EDITOR,
	});

	addGroup('expiry', {
		label: t('manager.subscriptionPolicies.expiry'),
		description: t('manager.subscriptionPolicies.expiryDescription'),
	});
	addFieldOptions('subscriptionExpiryPartial', 'radio', {
		groupId: 'expiry',
		label: t('manager.subscriptionPolicies.expiry'),
		options: [
			{
				value: false,
				label: `<strong>${t('manager.subscriptionPolicies.expiryFull')}</strong><br>${t('manager.subscriptionPolicies.expiryFullDescription')}`,
			},
			{
				value: true,
				label: `<strong>${t('manager.subscriptionPolicies.expiryPartial')}</strong><br>${t('manager.subscriptionPolicies.expiryPartialDescription')}`,
			},
		],
	});

	addGroup('reminders', {
		label: t('manager.subscriptionPolicies.expiryReminders'),
		description: t('manager.subscriptionPolicies.expiryRemindersDescription'),
	});
	[
		[
			'numMonthsBeforeSubscriptionExpiryReminder',
			t('manager.subscriptionPolicies.monthsBeforeExpiry'),
			getMonthOptions,
		],
		[
			'numWeeksBeforeSubscriptionExpiryReminder',
			t('manager.subscriptionPolicies.weeksBeforeExpiry'),
			getWeekOptions,
		],
		[
			'numMonthsAfterSubscriptionExpiryReminder',
			t('manager.subscriptionPolicies.monthsAfterExpiry'),
			getMonthOptions,
		],
		[
			'numWeeksAfterSubscriptionExpiryReminder',
			t('manager.subscriptionPolicies.weeksAfterExpiry'),
			getWeekOptions,
		],
	].forEach(([name, label, getOptions]) =>
		addFieldSelect(name, {
			groupId: 'reminders',
			label,
			options: [{value: 0, label: t('common.disabled')}, ...getOptions()],
		}),
	);

	addGroup('notifications', {
		label: t('manager.subscriptionPolicies.onlinePaymentNotifications'),
		description: t(
			'manager.subscriptionPolicies.onlinePaymentNotificationsDescription',
		),
	});
	const labels = {
		enableSubscriptionOnlinePaymentNotificationPurchaseIndividual: t(
			'manager.subscriptionPolicies.enableSubscriptionOnlinePaymentNotificationPurchaseIndividual',
		),
		enableSubscriptionOnlinePaymentNotificationPurchaseInstitutional: t(
			'manager.subscriptionPolicies.enableSubscriptionOnlinePaymentNotificationPurchaseInstitutional',
		),
		enableSubscriptionOnlinePaymentNotificationRenewIndividual: t(
			'manager.subscriptionPolicies.enableSubscriptionOnlinePaymentNotificationRenewIndividual',
		),
		enableSubscriptionOnlinePaymentNotificationRenewInstitutional: t(
			'manager.subscriptionPolicies.enableSubscriptionOnlinePaymentNotificationRenewInstitutional',
		),
	};
	addFieldOptions('onlinePaymentNotifications', 'checkbox', {
		groupId: 'notifications',
		label: t('manager.subscriptionPolicies.onlinePaymentNotifications'),
		description: isPaymentPossible
			? undefined
			: t('manager.subscriptionPolicies.onlinePaymentDisabled'),
		options: ONLINE_PAYMENT_NOTIFICATIONS.map((value) => ({
			value,
			label: labels[value],
			disabled: !isPaymentPossible,
		})),
	});

	addGroup('openAccess', {
		label: t('manager.subscriptionPolicies.openAccessOptions'),
	});
	addFieldOptions('enableOpenAccessNotification', 'checkbox', {
		groupId: 'openAccess',
		label: t('manager.subscriptionPolicies.openAccessOptions'),
		options: [
			{
				value: true,
				label: t(
					'manager.subscriptionPolicies.openAccessNotificationDescription',
				),
			},
		],
	});
}

/** The form shows the notifications as one list of boxes. */
export function toPolicyValues(policies) {
	return {
		onlinePaymentNotifications: ONLINE_PAYMENT_NOTIFICATIONS.filter(
			(name) => policies[name],
		),
		numMonthsBeforeSubscriptionExpiryReminder:
			policies.numMonthsBeforeSubscriptionExpiryReminder ?? 0,
		numWeeksBeforeSubscriptionExpiryReminder:
			policies.numWeeksBeforeSubscriptionExpiryReminder ?? 0,
		numMonthsAfterSubscriptionExpiryReminder:
			policies.numMonthsAfterSubscriptionExpiryReminder ?? 0,
		numWeeksAfterSubscriptionExpiryReminder:
			policies.numWeeksAfterSubscriptionExpiryReminder ?? 0,
	};
}

export function toPolicies({onlinePaymentNotifications, ...values}) {
	return {
		...values,
		...Object.fromEntries(
			ONLINE_PAYMENT_NOTIFICATIONS.map((name) => [
				name,
				onlinePaymentNotifications.includes(name),
			]),
		),
	};
}

function getMonthOptions() {
	return Array.from({length: MAX_MONTHS}, (_, i) => ({
		value: i + 1,
		label: getMonthsLabel(i + 1),
	}));
}

function getWeekOptions() {
	return Array.from({length: MAX_WEEKS}, (_, i) => ({
		value: i + 1,
		label: i ? `${i + 1} ${t('common.weeks')}` : t('common.oneWeek'),
	}));
}
