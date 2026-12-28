import {watch} from 'vue';
import {t} from '@/utils/i18n';
import {
	DATE_FIELDS,
	followChange,
	getChoices,
	getOptions,
} from './dateFormats.js';

export function addDateFields({form, addGroup, addField, getField}, settings) {
	const locales = form.value.supportedFormLocales.map(({key}) => key);
	const getUsual = (locale) =>
		Object.fromEntries(
			DATE_FIELDS.map((name) => [
				name,
				pkp.context.usualDateFormats?.[locale]?.[name] || pkp.context[name],
			]),
		);
	const getFormats = (locale) =>
		Object.fromEntries(
			DATE_FIELDS.map((name) => [name, getField(name).value[locale]]),
		);

	addGroup('dates', {
		label: t('manager.setup.dateTime.descriptionTitle'),
		description: t('manager.setup.dateTime.description'),
	});
	const labels = {
		dateFormatLong: t('manager.setup.dateTime.longDate'),
		dateFormatShort: t('manager.setup.dateTime.shortDate'),
		timeFormat: t('manager.setup.dateTime.time'),
		datetimeFormatLong: t('manager.setup.dateTime.longDateTime'),
		datetimeFormatShort: t('manager.setup.dateTime.shortDateTime'),
	};
	DATE_FIELDS.forEach((name) =>
		addField(name, {
			component: 'field-radio-input',
			groupId: 'dates',
			label: labels[name],
			isMultilingual: true,
			// What is not set is written as usual in the language.
			value: Object.fromEntries(
				locales.map((locale) => [
					locale,
					settings[name][locale] || getUsual(locale)[name],
				]),
			),
			options: {},
		}),
	);

	function setOptions(locale) {
		const choices = getChoices(getFormats(locale), getUsual(locale));
		DATE_FIELDS.forEach((name) => {
			const field = getField(name);
			field.options = {
				...field.options,
				[locale]: getOptions(
					choices[name],
					locale,
					t('manager.setup.dateTime.custom'),
				),
			};
		});
	}

	locales.forEach((locale) => {
		setOptions(locale);
		watch(
			() => JSON.stringify(getFormats(locale)),
			(now, before) => {
				// The languages of forms can change while the form is open.
				if (!form.value.supportedFormLocales.some(({key}) => key === locale)) {
					return;
				}
				const formats = JSON.parse(now);
				Object.entries(
					followChange(formats, JSON.parse(before), getUsual(locale)),
				).forEach(([name, format]) => {
					const field = getField(name);
					if (field.value[locale] !== format) {
						field.value = {...field.value, [locale]: format};
					}
				});
				setOptions(locale);
			},
		);
	});

	return Object.fromEntries(
		DATE_FIELDS.map((name) => [name, getField(name).value]),
	);
}
