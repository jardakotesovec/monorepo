import {ref} from 'vue';
import {useApp} from './useApp';
import {useLocalize} from './useLocalize';

/**
 * Errors by the path of a value, `{'authors.0.name': […]}`, as an object with
 * the same structure as the values: `{authors: {0: {name: […]}}}`
 */
export function structuredErrors(errors) {
	const result = {};
	for (const [path, messages] of Object.entries(errors)) {
		const keys = path.split('.');
		const last = keys.pop();
		let parent = result;
		for (const key of keys) {
			parent = parent[key] ??= {};
		}
		parent[last] = messages;
	}
	return result;
}

/** What a field has when nothing is entered */
function getEmptyValue(field, value) {
	if (field.component === 'field-slider') {
		return field.min;
	}
	return Array.isArray(value) || field.selected ? [] : '';
}

/**
 * Builds a form and works with its values. `form` has the props of Form.vue.
 *
 * @param {Object} [initialForm] - A form that was built before
 */
export function useForm(initialForm = {}) {
	const {t} = useLocalize();

	const form = ref(initialForm);

	/** For the event `set` of Form.vue */
	function set(id, changes) {
		Object.assign(form.value, changes);
	}

	/**
	 * The values
	 */

	const getField = (name) =>
		form.value.fields?.find((field) => field.name === name);

	const getValue = (name) => getField(name).value;

	/** @param {*} value - Of a field with suggestions the chosen ones, `[{value, label}]` */
	function setValue(name, value) {
		const field = getField(name);
		if (!field) {
			return;
		}
		if (!field.selected) {
			field.value = value;
			return;
		}
		const toValues = (selected) => selected.map(({value}) => value);
		field.selected = value;
		field.value = field.isMultilingual
			? Object.fromEntries(
					Object.entries(value).map(([locale, selected]) => [
						locale,
						toValues(selected),
					]),
				)
			: toValues(value);
	}

	function setValues(values) {
		Object.entries(values).forEach(([name, value]) => setValue(name, value));
	}

	/** Hidden values are sent with the others. */
	function setHiddenValue(name, value) {
		form.value.hiddenFields[name] = value;
	}

	function clearForm() {
		form.value.fields.forEach((field) =>
			setValue(
				field.name,
				field.isMultilingual
					? Object.fromEntries(
							form.value.supportedFormLocales.map(({key}) => [
								key,
								getEmptyValue(field, field.value[key]),
							]),
						)
					: getEmptyValue(field, field.value),
			),
		);
	}

	/** For a field that gets another value while its error is shown */
	function removeFieldError(name) {
		if (getField(name) && form.value.errors) {
			delete form.value.errors[name];
		}
	}

	/**
	 * Building
	 */

	/**
	 * Begins a form. See Form.vue for what is not described here.
	 *
	 * @param {string} id
	 * @param {Object} [options]
	 * @param {string} [options.action] - The address in the API. Without it, and without `customSubmit`, the form only tells its values.
	 * @param {Array} [options.locales] - The languages, `[{key, label}]`, unless they are those of the journal or the site
	 * @param {Function} [options.onSet] - Instead of set()
	 */
	function initEmptyForm(
		id,
		{
			action,
			method = 'POST',
			locales,
			spacingVariant = 'default',
			onSet = set,
			customSubmit,
			...options
		} = {},
	) {
		const {getCurrentLocale, getPrimaryLocale, getSupportedFormLocales} =
			useApp();

		Object.assign(form.value, {
			id,
			action: action || (customSubmit ? '' : 'emit'),
			method,
			customSubmit,
			spacingVariant,
			onSet,
			...options,
			pages: [],
			groups: [],
			fields: [],
			hiddenFields: {},
			primaryLocale: getPrimaryLocale(),
			visibleLocales: [...new Set([getPrimaryLocale(), getCurrentLocale()])],
			supportedFormLocales:
				locales ??
				Object.entries(getSupportedFormLocales()).map(([key, label]) => ({
					key,
					label,
				})),
		});
	}

	/** @param {Object} [page] - `submitButton`, `cancelButton`, `previousButton` and `draftButton`, each `{label}` */
	function addPage(id, page) {
		form.value.pages.push({id, ...page});
	}

	/**
	 * @param {string} id
	 * @param {Object} [group] - `label`, `description`, `pageId`, `showWhen` or a `groupComponent` of its own
	 * @param {Object} [options]
	 * @param {boolean} [options.override] - Changes the group if there is one with this id
	 * @param {string} [options.positionAfter] - The id of the group that goes before
	 */
	function addGroup(id, group = {}, {override = false, positionAfter} = {}) {
		const added = {id, pageId: 'default', ...group};
		const {groups} = form.value;
		const existing = groups.find((group) => group.id === id);
		if (existing && override) {
			Object.assign(existing, added);
			return;
		}
		const index = groups.findIndex(({id}) => id === positionAfter);
		groups.splice(index === -1 ? groups.length : index + 1, 0, added);
	}

	/**
	 * Every field takes the props of its component (see components/Form/fields) and
	 * `groupId`, `showWhen` and `isInert`, for a field whose value is not sent.
	 *
	 * @param {string} name
	 * @param {Object} field - With a `component`, or the name of one in components/Form/fieldComponents.js. The functions below know it.
	 * @param {Object} [options] - Mostly for plugins that change a form
	 * @param {boolean} [options.override] - Changes the field if there is one with this name
	 * @param {string} [options.positionBefore] - The name of the field that follows
	 * @param {string} [options.positionAfter] - The name of the field that goes before
	 */
	function addField(
		name,
		field,
		{override = false, positionBefore, positionAfter} = {},
	) {
		const added = {name, groupId: 'default', ...field};
		const existing = getField(name);
		if (existing && override) {
			Object.assign(existing, added);
			return;
		}

		const {fields} = form.value;
		const index = fields.findIndex(
			({name}) => name === (positionBefore ?? positionAfter),
		);
		if (index === -1) {
			fields.push(added);
		} else {
			fields.splice(positionBefore ? index : index + 1, 0, added);
		}
	}

	const addFieldText = (name, field, options) =>
		addField(name, {component: 'field-text', ...field}, options);

	const addFieldDate = (name, field, options) =>
		addField(name, {component: 'field-date', ...field}, options);

	const addFieldTextArea = (name, field, options) =>
		addField(name, {component: 'field-textarea', ...field}, options);

	const addFieldRichTextArea = (name, field, options) =>
		addField(
			name,
			{
				component: 'field-rich-textarea',
				toolbar: 'bold italic superscript subscript | link',
				plugins: ['link'],
				...field,
			},
			options,
		);

	/** For the text of a letter, into which prepared texts can be put */
	const addFieldPreparedContent = (name, field, options) =>
		addField(
			name,
			{component: 'field-prepared-content', value: '', ...field},
			options,
		);

	const addFieldSelect = (name, field, options) =>
		addField(name, {component: 'field-select', ...field}, options);

	const addFieldMultiSelect = (name, field, options) =>
		addField(
			name,
			{component: 'field-multi-select', value: [], ...field},
			options,
		);

	/** @param {string} type - `checkbox` or `radio` */
	const addFieldOptions = (name, type, field, options) =>
		addField(
			name,
			{component: 'field-options', type, value: [], ...field},
			options,
		);

	/** One box, for yes or no */
	const addFieldCheckbox = (name, field, options) =>
		addField(
			name,
			{component: 'field-checkbox', value: false, ...field},
			options,
		);

	/** Keywords and the like */
	const addFieldControlledVocab = (name, field, options) =>
		addField(name, {component: 'field-controlled-vocab', ...field}, options);

	/** A text to read, no field */
	const addFieldHtml = (name, field, options) =>
		addField(name, {component: 'field-html', ...field}, options);

	/**
	 * The file goes to the API at once; the value is `{uploadId}`, or for a file that
	 * was saved before `{name, url}`.
	 *
	 * @param {string} name
	 * @param {Object} [field] - `acceptedFiles`, e.g. `image/png,image/jpeg`
	 */
	const addFieldUpload = (
		name,
		{acceptedFiles = null, ...field} = {},
		options,
	) =>
		addField(
			name,
			{
				component: 'field-upload',
				uploadFileLabel: t('common.upload.addFile'),
				restoreLabel: t('common.upload.restore'),
				value: null,
				...field,
				options: {acceptedFiles, ...field.options},
			},
			options,
		);

	/** The same for an image, with a description: `{uploadId, altText}` */
	const addFieldUploadImage = (name, field, options) =>
		addFieldUpload(
			name,
			{
				component: 'field-upload-image',
				acceptedFiles: 'image/jpeg,image/png,image/gif,image/webp',
				altTextLabel: t('common.altText'),
				altTextDescription: t('common.altTextInstructions'),
				thumbnailDescription: t('common.upload.thumbnailPreview'),
				...field,
			},
			options,
		);

	return {
		form,
		set,
		getField,
		getValue,
		setValue,
		setValues,
		setHiddenValue,
		clearForm,
		removeFieldError,
		structuredErrors,

		initEmptyForm,
		addPage,
		addGroup,
		addField,
		addFieldText,
		addFieldDate,
		addFieldTextArea,
		addFieldRichTextArea,
		addFieldPreparedContent,
		addFieldSelect,
		addFieldMultiSelect,
		addFieldOptions,
		addFieldCheckbox,
		addFieldControlledVocab,
		addFieldHtml,
		addFieldUpload,
		addFieldUploadImage,
	};
}
