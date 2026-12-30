import {app} from '@/app/app.js';
import {t} from '@/utils/i18n';

export function getPaymentTypeLabel(type) {
	const known = app.paymentTypes.find((known) => known.type === type);
	return known ? t(known.labelKey) : type;
}

/** What one can pay for at present */
export function getPaymentTypeOptions() {
	return app.paymentTypes
		.filter(({isPast}) => !isPast)
		.map(({type, labelKey}) => ({value: type, label: t(labelKey)}));
}
