import {computed, onBeforeUnmount, reactive} from 'vue';
import {t} from '@/utils/i18n';
import {useFieldStatus} from './useFieldStatus';

/** What every field takes: `defineProps({...fieldProps, size: {…}})` */
export const fieldProps = {
	/** The name of the value in the API */
	name: {type: String, default: undefined},
	/** The kind of field, e.g. `field-text`. For the form, which looks for the component. */
	component: {type: [String, Object], default: undefined},
	label: {type: String, default: undefined},
	/** Can have HTML code */
	description: {type: String, default: undefined},
	/** Can have HTML code */
	tooltip: {type: String, default: undefined},
	/** The group of the form in which the field is */
	groupId: {type: String, default: undefined},
	/** Only for what is shown: the value is not sent with the form. */
	isInert: Boolean,
	/** One value for each language of the form */
	isMultilingual: Boolean,
	/** `true`, or `[name, values]`: only if another field has one of these values */
	isRequired: {type: [Boolean, Array], default: false},
	/** The name of another field that has to have a value before this one is shown, or `[name, values]` */
	showWhen: {type: [String, Array], default: undefined},
	/** Leaves the field out where the form is only for reading */
	hideOnDisplay: Boolean,
	/** For a field with `isMultilingual` an object, `{en: …}` */
	value: {type: null, required: true},

	// From the form, not from the one who adds the field:
	formId: {type: String, default: undefined},
	primaryLocale: {type: String, default: undefined},
	/** The language of this input, if the field is multilingual */
	localeKey: {type: String, default: undefined},
	/** The languages of the form, `[{key, label}]` */
	locales: {type: Array, default: () => []},
	/** The messages for all fields, by name */
	allErrors: {type: Object, default: () => ({})},
};

/**
 * - `change`: `(name, prop, value, localeKey)`, mostly with the prop `value`. For each letter that is typed.
 * - `set-errors`: `(name, messages, localeKey)`
 */
export const fieldEmits = ['change', 'set-errors'];

/**
 * The value, the messages and the ids of a field. `<FieldFrame :field="field">`
 * shows the label and all that stands around the input.
 *
 * @param {Object} props - With those of `fieldProps`
 * @param {Function} emit - With the events of `fieldEmits`
 * @param {Object} [options]
 * @param {Ref<Array>} [options.notes] - Messages of the field itself that do not keep the form from being saved
 */
export function useField(props, emit, {notes} = {}) {
	const {isRequiredNow} = useFieldStatus(props);

	const inLanguage = (values) =>
		props.isMultilingual ? values?.[props.localeKey] : values;

	const getId = (part) =>
		[
			props.formId,
			props.name,
			part,
			props.isMultilingual && props.localeKey.replace('@', '_'),
		]
			.filter(Boolean)
			.join('-');

	const isPrimaryLocale = computed(
		() => !props.isMultilingual || props.localeKey === props.primaryLocale,
	);
	const localeLabel = computed(() =>
		isPrimaryLocale.value
			? ''
			: props.locales.find(({key}) => key === props.localeKey).label,
	);
	const errors = computed(() => [
		...(inLanguage(props.allErrors[props.name] ?? []) ?? []),
		...(notes?.value ?? []),
	]);
	const hasLanguages = computed(
		() => props.isMultilingual && props.locales.length > 1,
	);
	const ids = {
		controlId: computed(() => getId('control')),
		tooltipId: computed(() => getId('tooltip')),
		descriptionId: computed(() => getId('description')),
		errorId: computed(() => getId('error')),
		progressId: computed(() => getId('multilingualProgress')),
	};

	onBeforeUnmount(() => emit('set-errors', props.name, [], props.localeKey));

	return reactive({
		getId,
		...ids,
		currentValue: computed({
			get: () => inLanguage(props.value),
			set: (value) =>
				emit('change', props.name, 'value', value, props.localeKey),
		}),
		errors,
		isInvalid: computed(() => errors.value.length > 0),
		isRequiredNow,
		isPrimaryLocale,
		label: computed(() => props.label),
		localeLabel,
		/** The label for screen readers, with the language if it is not the first one */
		multilingualLabel: computed(() =>
			localeLabel.value
				? t('form.multilingualLabel', {
						label: props.label,
						localeName: localeLabel.value,
					})
				: props.label,
		),
		// These stand only at the first language.
		description: computed(() => isPrimaryLocale.value && props.description),
		tooltip: computed(() => isPrimaryLocale.value && props.tooltip),
		/** Of all languages only the first one is required. */
		showRequired: computed(() => isRequiredNow.value && isPrimaryLocale.value),
		/** The attribute `name` of the input */
		inputName: computed(() =>
			props.isMultilingual ? `${props.name}-${props.localeKey}` : props.name,
		),
		hasLanguages,
		languageCount: computed(() => props.locales.length),
		completedLanguageCount: computed(
			() =>
				Object.values((props.isMultilingual && props.value) || {}).filter(
					(value) => (Array.isArray(value) ? value.length : value),
				).length,
		),
		/** The attribute `aria-describedby` of the input */
		describedBy: computed(
			() =>
				[
					isPrimaryLocale.value && props.description && ids.descriptionId.value,
					isPrimaryLocale.value && props.tooltip && ids.tooltipId.value,
					errors.value.length && ids.errorId.value,
					hasLanguages.value && ids.progressId.value,
				]
					.filter(Boolean)
					.join(' ') || undefined,
		),
	});
}
