import {markRaw} from 'vue';
import {TEXT_EDITOR} from '@/components/Form/editors';
import {
	getDurationLabel,
	getPriceLabel,
} from '@/managers/SubscriptionTypeManager/subscriptionTypes.js';
import {t} from '@/utils/i18n';
import {useUrl} from '@/composables/useUrl';
import {useLocalize} from '@/composables/useLocalize';
import FieldSubscriber from './FieldSubscriber.vue';
import {getStatusOptions} from './subscriptionStatuses.js';

/**
 * The form to add a subscription, or to edit the given one
 *
 * @param {Object} form
 * @param {Object} context
 * @param {Object} [context.subscription]
 * @param {Array} context.subscriptionTypes - To choose from: all for institutions, or all for readers
 * @param {Array|null} context.institutions - To choose from, for the subscription of one
 */
export function buildSubscriptionForm(
	form,
	{subscription, subscriptionTypes, institutions},
) {
	const {localize} = useLocalize();
	const {
		initEmptyForm,
		addPage,
		addGroup,
		addField,
		addFieldDate,
		addFieldOptions,
		addFieldRichTextArea,
		addFieldSelect,
		addFieldText,
		addFieldTextArea,
		setValues,
	} = form;

	const typesWithEnd = subscriptionTypes
		.filter(({duration}) => duration)
		.map(({id}) => id);

	initEmptyForm('subscription', {
		action: useUrl(
			subscription ? `subscriptions/${subscription.id}` : 'subscriptions',
		).apiUrl.value,
		method: subscription ? 'PATCH' : 'POST',
		toRequest: (values) =>
			typesWithEnd.includes(values.typeId)
				? values
				: {...values, startDate: null, endDate: null},
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addField('userId', {
		component: markRaw(FieldSubscriber),
		label: institutions
			? t('manager.subscriptions.contact')
			: t('manager.subscriptions.form.userId'),
		subscriber: subscription?.user ?? null,
		isRequired: true,
		value: subscription?.user?.id ?? null,
	});

	if (institutions) {
		addFieldSelect('institutionId', {
			label: t('manager.subscriptions.form.institution'),
			options: withCurrent(institutions, subscription?.institution).map(
				({id, name}) => ({
					value: id,
					label: localize(name),
				}),
			),
			isRequired: true,
			value: null,
		});
	}

	addFieldSelect('typeId', {
		label: t('manager.subscriptions.form.typeId'),
		options: subscriptionTypes.map(({id, name, duration, ...type}) => ({
			value: id,
			label: `${localize(name)} - ${getDurationLabel(duration)} - ${getPriceLabel(type)}`,
		})),
		isRequired: true,
		value: subscriptionTypes.length === 1 ? subscriptionTypes[0].id : null,
	});
	addFieldSelect('status', {
		label: t('manager.subscriptions.form.status'),
		options: getStatusOptions(),
		isRequired: true,
		value: 'active',
	});

	// Others never end.
	addFieldDate('startDate', {
		label: t('manager.subscriptions.form.dateStart'),
		size: 'small',
		isRequired: ['typeId', typesWithEnd],
		showWhen: ['typeId', typesWithEnd],
		value: null,
	});
	addFieldDate('endDate', {
		label: t('manager.subscriptions.form.dateEnd'),
		size: 'small',
		isRequired: ['typeId', typesWithEnd],
		showWhen: ['typeId', typesWithEnd],
		value: null,
	});

	if (institutions) {
		addFieldTextArea('mailingAddress', {
			label: t('manager.subscriptions.form.institutionMailingAddress'),
			size: 'small',
			value: '',
		});
		addFieldText('domain', {
			label: t('manager.subscriptions.form.domain'),
			description: t('manager.subscriptions.form.domainInstructions'),
			value: '',
		});
	} else {
		addFieldText('membership', {
			label: t('manager.subscriptions.form.membership'),
			description: t('manager.subscriptions.form.membershipInstructions'),
			value: '',
		});
	}

	addFieldText('referenceNumber', {
		label: t('manager.subscriptions.form.referenceNumber'),
		value: '',
	});
	addFieldRichTextArea('notes', {
		...TEXT_EDITOR,
		isMultilingual: false,
		label: t('manager.subscriptions.form.notes'),
		value: '',
	});
	addFieldOptions('notify', 'checkbox', {
		label: t('email.email'),
		options: [
			{value: true, label: t('manager.subscriptions.form.notifyEmail')},
		],
		value: false,
	});

	if (subscription) {
		setValues({
			...subscription,
			typeId: subscription.type.id,
			institutionId: subscription.institution?.id ?? null,
		});
	}
}

/** A subscription keeps its institution when that is deleted. */
function withCurrent(institutions, current) {
	return !current || institutions.some(({id}) => id === current.id)
		? institutions
		: [...institutions, current];
}
