import {TEXT_EDITOR} from '@/components/Form/editors';
import {useFetch} from '@/composables/useFetch';
import {useUrl} from '@/composables/useUrl';
import {t} from '@/utils/i18n';
import {getFormatOptions} from './subscriptionTypes.js';

/** The form to add a type of subscriptions, or to edit the given one */
export async function buildSubscriptionTypeForm(form, type) {
	const {data: currencies, fetch} = useFetch(useUrl('currencies').apiUrl);
	await fetch();

	const {
		initEmptyForm,
		addPage,
		addGroup,
		addFieldText,
		addFieldOptions,
		addFieldRichTextArea,
		addFieldSelect,
		setValues,
	} = form;

	initEmptyForm('subscriptionType', {
		action: useUrl(type ? `subscriptionTypes/${type.id}` : 'subscriptionTypes')
			.apiUrl.value,
		method: type ? 'PATCH' : 'POST',
		toRequest: ({isInstitutional, needsMembership, duration, ...values}) => ({
			...values,
			duration: duration || null,
			...(!type?.subscriptionCount && {isInstitutional}),
			needsMembership: needsMembership && !isInstitutional,
		}),
	});
	addPage('default', {submitButton: {label: t('common.save')}});
	addGroup('default');

	addFieldText('name', {
		label: t('manager.subscriptionTypes.form.typeName'),
		size: 'large',
		isMultilingual: true,
		isRequired: true,
		value: {},
	});
	addFieldRichTextArea('description', {
		label: t('manager.subscriptionTypes.form.description'),
		...TEXT_EDITOR,
		isMultilingual: true,
		value: {},
	});
	addFieldText('cost', {
		label: t('manager.subscriptionTypes.form.cost'),
		description: t('manager.subscriptionTypes.form.costInstructions'),
		size: 'small',
		isRequired: true,
		value: '',
	});
	addFieldSelect('currency', {
		label: t('manager.subscriptionTypes.form.currency'),
		options: getCurrencyOptions(currencies.value?.data ?? [], type?.currency),
		isRequired: true,
		value: currencies.value?.meta.default ?? null,
	});
	addFieldSelect('format', {
		label: t('manager.subscriptionTypes.form.format'),
		options: getFormatOptions(),
		isRequired: true,
		value: 'online',
	});
	addFieldText('duration', {
		label: t('manager.subscriptionTypes.form.duration'),
		description: t('manager.subscriptionTypes.form.durationInstructions'),
		inputType: 'number',
		size: 'small',
		value: '',
	});
	addFieldOptions('isInstitutional', 'radio', {
		label: t('manager.subscriptionTypes.form.subscriptions'),
		options: [
			{value: false, label: t('manager.subscriptionTypes.form.individual')},
			{value: true, label: t('manager.subscriptionTypes.form.institutional')},
		].map((option) => ({
			...option,
			// The subscriptions would belong to nobody.
			disabled: type?.subscriptionCount > 0,
		})),
		value: false,
	});
	addFieldOptions('needsMembership', 'checkbox', {
		label: t('manager.subscriptions.form.membership'),
		options: [
			{value: true, label: t('manager.subscriptionTypes.form.membership')},
		],
		value: false,
		showWhen: ['isInstitutional', false],
	});
	addFieldOptions('isHidden', 'checkbox', {
		label: t('manager.subscriptionTypes.form.options'),
		options: [{value: true, label: t('manager.subscriptionTypes.form.public')}],
		value: false,
	});

	if (type) {
		setValues({...type, duration: type.duration ?? ''});
	}
}

/** The currency of an old type may not be offered any more. */
function getCurrencyOptions(currencies, current) {
	const options = currencies.map(({code, name}) => ({
		value: code,
		label: `${name} (${code})`,
	}));
	return !current || options.some(({value}) => value === current)
		? options
		: [{value: current, label: current}, ...options];
}
