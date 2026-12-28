import {t} from '@/utils/i18n';

export function getFormatLabel(format) {
	return {
		online: t('subscriptionTypes.format.online'),
		print: t('subscriptionTypes.format.print'),
		printAndOnline: t('subscriptionTypes.format.printOnline'),
	}[format];
}

export function getFormatOptions() {
	return ['online', 'print', 'printAndOnline'].map((value) => ({
		value,
		label: getFormatLabel(value),
	}));
}

/** For how long somebody subscribes, such as "2 years" or "1 year 6 months" */
export function getDurationLabel(months) {
	if (!months) {
		return t('subscriptionTypes.nonExpiring');
	}
	const years = Math.floor(months / 12);
	const rest = months % 12;
	return [
		years &&
			`${years} ${years === 1 ? t('subscriptionTypes.year') : t('subscriptionTypes.years')}`,
		rest && getMonthsLabel(rest),
	]
		.filter(Boolean)
		.join(' ');
}

/** Only in months, such as "1 month" or "18 months" */
export function getMonthsLabel(months) {
	return `${months} ${months === 1 ? t('subscriptionTypes.month') : t('subscriptionTypes.months')}`;
}

export function getPriceLabel({cost, currency}) {
	return `${cost} (${currency})`;
}
