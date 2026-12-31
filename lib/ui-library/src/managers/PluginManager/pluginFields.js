import {TEXT_EDITOR} from '@/components/Form/editors';
import {toLines} from '@/utils/toLines';

/**
 * Which field of a form asks for a setting of a plugin
 *
 * @param {Object} setting - From the API, one of `fields` of the settings of a plugin
 * @returns {Object|null} For addField() of useForm(); null if a form cannot ask for it
 */
export function toFormField(setting) {
	const {label, isLocalized, isRequired, isReadOnly, onlyIf} = setting;
	const props = getProps(setting);

	return (
		props && {
			label,
			description: setting.description ?? '',
			isMultilingual: isLocalized,
			isRequired,
			disabled: isReadOnly,
			isInert: isReadOnly,
			...(onlyIf ? {showWhen: [onlyIf.name, onlyIf.value]} : {}),
			...props,
		}
	);
}

/** Up to this number all choices are shown at once. */
const FEW = 5;

function getProps({
	type,
	options,
	hasDefault,
	heading,
	label,
	input,
	isSecret,
	isLocalized,
	isOrdered,
	hasValue,
}) {
	const empty = isLocalized ? {} : '';

	if (isSecret) {
		return {
			component: 'field-text',
			inputType: 'password',
			value: empty,
			// What is stored is not shown, so nobody can be made to enter it again.
			...(hasValue ? {isRequired: false} : {}),
		};
	}

	if (type === 'list') {
		return options.length
			? {
					component: 'field-options',
					type: 'checkbox',
					options,
					isOrderable: isOrdered,
					value: [],
				}
			: {component: 'field-textarea', size: 'small', value: ''};
	}

	if (options.length && options.length <= FEW && hasDefault) {
		return {component: 'field-options', type: 'radio', options, value: ''};
	}

	if (options.length) {
		return {component: 'field-select', options, value: ''};
	}

	switch (type) {
		case 'string':
			if (input === 'color') {
				return {component: 'field-color', value: ''};
			}
			if (input === 'multiline') {
				return {component: 'field-textarea', value: empty};
			}
			return {component: 'field-text', size: 'large', value: empty};
		case 'html':
		case 'inlineHtml':
			return {
				component: 'field-rich-textarea',
				toolbar:
					type === 'html'
						? TEXT_EDITOR.toolbar
						: TEXT_EDITOR.toolbar.split(' | ')[0],
				plugins: TEXT_EDITOR.plugins,
				value: empty,
			};
		case 'integer':
		case 'number':
			return {
				component: 'field-text',
				inputType: 'number',
				size: 'small',
				value: '',
			};
		case 'boolean':
			return {
				component: 'field-options',
				type: 'checkbox',
				// It stands beside the box. As a legend it would be there twice.
				label: heading ?? '',
				options: [{value: true, label}],
				value: false,
			};
		case 'date':
			return {component: 'field-date', size: 'small', value: null};
		case 'dateTime':
			return {
				component: 'field-text',
				inputType: 'datetime-local',
				value: '',
			};
		default:
			return null;
	}
}

/** Lists without options are written one value per line. */
const isWrittenList = ({type, options}) => type === 'list' && !options.length;

/** The stored values as the fields have them */
export function toFormValues(settings, values) {
	return Object.fromEntries(
		settings
			.filter(({name}) => name in values)
			.map((setting) => {
				const value = values[setting.name];

				if (isWrittenList(setting)) {
					return [setting.name, (value ?? []).join('\n')];
				}
				if (setting.type === 'dateTime') {
					return [setting.name, value ? value.slice(0, 16) : ''];
				}
				return [setting.name, value];
			}),
	);
}

/**
 * What is chosen in an open list although it is not offered, e.g. a block
 * whose plugin is switched off. The form cannot show it, but it has to stay.
 */
function getUnknown({type, options, isOpen}, stored) {
	return type === 'list' && options.length && isOpen
		? (stored ?? []).filter((item) =>
				options.every(({value}) => value !== item),
			)
		: [];
}

/**
 * The values of the fields as the API takes them
 *
 * @param {Array} settings
 * @param {Object} values - Of the fields
 * @param {Object} stored - The values from the API that the form began with
 */
export function toSettings(settings, values, stored = {}) {
	return Object.fromEntries(
		settings
			.filter(({name}) => name in values)
			// An empty field means that the secret stays as it is.
			.filter(({name, isSecret}) => !isSecret || isFilled(values[name]))
			.map((setting) => {
				const value = values[setting.name];

				if (isWrittenList(setting)) {
					return [setting.name, toLines(value)];
				}
				const unknown = getUnknown(setting, stored[setting.name]);
				if (unknown.length) {
					return [setting.name, [...new Set([...(value ?? []), ...unknown])]];
				}
				if (['integer', 'number'].includes(setting.type)) {
					return [setting.name, isFilled(value) ? Number(value) : null];
				}
				return [setting.name, value === '' ? null : value];
			}),
	);
}

function isFilled(value) {
	return value !== null && typeof value === 'object'
		? Object.values(value).some(isFilled)
		: value !== '' && value !== null && value !== undefined;
}
