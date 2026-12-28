<template>
	<form
		ref="root"
		class="pkpForm -pkpClearfix"
		:method="method"
		:action="action"
		@submit.prevent
	>
		<!-- Enter in a field presses the first button of a form: that is this one, which does nothing. -->
		<input type="submit" class="hidden" />
		<input
			v-for="(value, name) in hiddenFields"
			:key="name"
			type="hidden"
			:name="name"
			:value="value"
		/>
		<FormLocales
			v-if="availableLocales.length > 1"
			:locales="availableLocales"
			:visible="visibleLocales"
			@update-locales="setVisibleLocales"
		/>
		<div v-if="pages.length > 1" class="pkpForm__pageNav">
			<ol class="pkpForm__pageNavList">
				<li
					v-for="page in pages"
					:key="page.id"
					class="pkpForm__pageNavListItem"
				>
					<button
						class="pkpForm__pageNavPage"
						:class="{
							'pkpForm__pageNavPage--current': page.id === currentPage,
						}"
						@click.prevent="openPage(page.id)"
					>
						{{ page.label }}
					</button>
					<Icon
						v-if="pageIdsWithErrors.includes(page.id)"
						icon="Error"
						class="h-4 w-4"
						:inline="true"
					/>
				</li>
			</ol>
		</div>
		<div
			class="pkpFormPages"
			:class="{
				'pkpForm--hasManyVisibleLocales':
					visibleLocales.length > 1 && hasMultilingualFields,
			}"
		>
			<FormPage
				v-for="(page, index) in pages"
				:key="page.id"
				v-bind="page"
				:groups="groups"
				:fields="fields"
				:errors="errors"
				:form-id="id"
				:can-submit="canSubmit"
				:is-current-page="currentPage === page.id"
				:is-last-page="index === pages.length - 1"
				:can-try-again="canTryAgain"
				:last-save-timestamp="lastSaveTimestamp"
				:primary-locale="primaryLocale"
				:visible-locales="visibleLocales"
				:available-locales="availableLocales"
				:is-saving="isSaving"
				:show-error-footer="showErrorFooter"
				:spacing-variant="spacingVariant"
				:display-only="displayOnly"
				:field-heading-element="fieldHeadingElement"
				@change="onFieldChanged"
				@page-submitted="openNextPageOrSubmit"
				@previous-page="openPreviousPage"
				@show-field="showField"
				@show-locale="showLocale"
				@cancel="emit('cancel', id, submitValues)"
				@save-draft="saveDraft"
				@set-errors="(errors) => emit('set', id, {errors})"
			/>
		</div>
	</form>
</template>

<script setup>
import {
	computed,
	inject,
	nextTick,
	onMounted,
	provide,
	ref,
	useTemplateRef,
	watch,
} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useScrollTo} from '@/composables/useScrollTo';
import {useSavedFormsStore} from '@/stores/savedFormsStore';
import FormLocales from './FormLocales.vue';
import FormPage from './FormPage.vue';
import {
	changeField,
	errorsAfterChange,
	requireWhen,
	sortErrors,
	toRequestValues,
	validateForm,
} from './formHelpers';

const props = defineProps({
	/** The name of the form, unique on the page */
	id: {type: String, required: true},
	/** `POST`, `PATCH` or `PUT` */
	method: {type: String, default: ''},
	/** The address in the API, or `emit`: then the event `success` has the values, and nothing is sent. */
	action: {type: String, default: ''},
	canSubmit: {type: Boolean, default: true},
	/** The messages, by the name of the field. The form finds them itself when it is sent. */
	errors: {type: Object, default: () => ({})},
	/** See useForm(), which makes all of this */
	fields: {type: Array, default: () => []},
	groups: {type: Array, default: () => []},
	pages: {type: Array, default: () => []},
	/** Values that are sent and not seen */
	hiddenFields: {type: Object, default: () => ({})},
	/** The language of the journal, the submission or the site. Fields in several languages need a value in this one. */
	primaryLocale: {type: String, default: undefined},
	/** The languages that are shown now */
	visibleLocales: {type: Array, default: () => []},
	/** All languages of the form, `[{key, label}]` */
	supportedFormLocales: {type: Array, default: () => []},
	/** Sends the values in another way: `async (values) => ({data, validationError})`, as from useFetch() */
	customSubmit: {type: Function, default: undefined},
	/** Changes the values into what the API takes, where that differs from the fields */
	toRequest: {type: Function, default: undefined},
	/** Whether the footer says how many errors there are */
	showErrorFooter: {type: Boolean, default: true},
	/** `fullWidth` for a form in a dialog, which has its own space around */
	spacingVariant: {type: String, default: 'default'},
	/** The values are only shown. */
	displayOnly: Boolean,
	/** The id of the group to scroll to at the start */
	startAt: {type: String, default: undefined},
	/** For the labels of a form with `displayOnly` */
	fieldHeadingElement: {type: String, default: 'h4'},
});

const emit = defineEmits([
	/** With the id of the form and the props that have to change */
	'set',
	/** With what was added or edited, as the API gives it, and the `meta` of the answer */
	'success',
	/** With the id of the form and its values */
	'cancel',
	/** When the `draftButton` has saved what is there so far */
	'draft-saved',
]);

const {t} = useLocalize();
const {notify} = useNotify();
const {scrollTo} = useScrollTo();
const {tellSaved} = useSavedFormsStore();
const markDataChanged = inject('markDataChanged', null);
provide('requireWhen', (isRequired) => requireWhen(isRequired, props.fields));

const root = useTemplateRef('root');
const isSaving = ref(false);
const lastSaveTimestamp = ref(-1);

/**
 * Languages
 */
const hasMultilingualFields = computed(() =>
	props.fields.some((field) => field.isMultilingual),
);
const availableLocales = computed(() => {
	const isPrimary = ({key}) => key === props.primaryLocale;
	return hasMultilingualFields.value
		? [
				...props.supportedFormLocales.filter(isPrimary),
				...props.supportedFormLocales.filter((locale) => !isPrimary(locale)),
			]
		: [];
});

function setVisibleLocales(visibleLocales) {
	emit('set', props.id, {visibleLocales});
}

function showLocale(locale) {
	if (!props.visibleLocales.includes(locale)) {
		setVisibleLocales([props.primaryLocale, locale]);
	}
}

/**
 * Pages
 */
const currentPage = ref(props.pages[0]?.id);

const pageIdsWithErrors = computed(() => {
	const groupIds = props.fields
		.filter(({name}) => name in props.errors)
		.map(({groupId}) => groupId);
	return props.groups
		.filter(({id}) => groupIds.includes(id))
		.map(({pageId}) => pageId);
});

function openPage(id) {
	currentPage.value = id;
	scrollTo(root.value, {offset: -50});
}

/** The page before or after the current one */
function getPage(by) {
	const index = props.pages.findIndex(({id}) => id === currentPage.value);
	return props.pages[index + by];
}

function openPreviousPage() {
	const page = getPage(-1);
	if (page) {
		openPage(page.id);
	}
}

function openNextPageOrSubmit() {
	const page = getPage(1);
	if (page) {
		openPage(page.id);
	} else {
		submit();
	}
}

/**
 * Values
 */
const submitValues = computed(() => {
	const values = {
		...toRequestValues(props.fields, props.supportedFormLocales),
		...props.hiddenFields,
	};
	return props.toRequest ? props.toRequest(values) : values;
});

/**
 * A field can change twice in one moment, e.g. its value and `unfinished`. The
 * props have the first change only when the page is updated, so it is kept here.
 */
let latestFields = props.fields;
watch(
	() => props.fields,
	(fields) => (latestFields = fields),
	{flush: 'sync'},
);

/**
 * What the server refuses can depend on several fields, e.g. one of three boxes
 * is needed. The message stands at one of them, so a change of any may solve it.
 */
const namesRefusedByServer = ref([]);
const hasChangedSince = ref(false);
const canTryAgain = computed(
	() =>
		hasChangedSince.value &&
		Object.keys(props.errors).every((name) =>
			namesRefusedByServer.value.includes(name),
		),
);

function onFieldChanged(name, prop, value, localeKey) {
	hasChangedSince.value = true;
	latestFields = changeField(latestFields, name, prop, value, localeKey);
	emit('set', props.id, {
		fields: latestFields,
		errors: errorsAfterChange(props.errors, name, localeKey, latestFields),
	});
}

async function submit() {
	if (!props.canSubmit) {
		return;
	}
	const errors = validateForm(props.fields, props.groups, props.primaryLocale);
	if (Object.keys(errors).length) {
		namesRefusedByServer.value = namesRefusedByServer.value.filter(
			(name) => !errors[name],
		);
		const allErrors = {...props.errors, ...errors};
		emit('set', props.id, {errors: allErrors});
		notifyNotSaved(allErrors);
		return;
	}
	if (canTryAgain.value) {
		emit('set', props.id, {errors: {}});
	}
	if (props.action === 'emit') {
		emit('success', submitValues.value);
		return;
	}

	isSaving.value = true;
	const {data, meta, validationError} = await (props.customSubmit ?? send)(
		submitValues.value,
	);
	if (validationError) {
		showErrors(validationError);
	} else if (data) {
		onSaved(data, meta);
	}
	isSaving.value = false;
}

/** Any other error than invalid input is shown by useFetch(). */
async function send(body) {
	const {fetch, data, isSuccess, validationError} = useFetch(props.action, {
		method: props.method,
		body,
		expectValidationError: true,
	});
	await fetch();
	return {
		// Some answers are empty, such as that to a message.
		data: isSuccess.value ? (data.value?.data ?? {}) : null,
		meta: data.value?.meta,
		validationError: validationError.value,
	};
}

function onSaved(saved, meta) {
	// Before emitting: those who hear of it often close the side modal.
	markDataChanged?.();
	emit('success', saved, meta);
	lastSaveTimestamp.value = Date.now();
	tellSaved(props.id);

	if (props.action) {
		emit('set', props.id, {
			fields: props.fields.map((field) => {
				if (saved[field.name] !== undefined) {
					field.value = saved[field.name];
				}
				return field;
			}),
		});
	}
}

/** Saves what is there so far, also if something is missing. */
async function saveDraft(save) {
	isSaving.value = true;
	const {data, validationError} = await save(submitValues.value);
	if (validationError) {
		showErrors(validationError);
	} else if (data) {
		emit('draft-saved', data);
		lastSaveTimestamp.value = Date.now();
	}
	isSaving.value = false;
}

/**
 * Errors
 */
function showErrors(problem) {
	const {errors, others} = sortErrors(problem, props.fields);
	namesRefusedByServer.value = Object.keys(errors);
	hasChangedSince.value = false;
	emit('set', props.id, {errors});

	// What belongs to no field would otherwise be seen by nobody.
	if (others.length) {
		others.forEach((message) => notify(message, 'warning'));
	} else {
		notifyNotSaved(errors);
	}
}

function notifyNotSaved(errors) {
	notify(t('form.errors', {count: Object.keys(errors).length}), 'warning');
}

/** Opens the page with the field and puts the cursor into it. */
async function showField(name) {
	const field = props.fields.find((field) => field.name === name);
	const group = props.groups.find(({id}) => id === field?.groupId);
	if (!group) {
		return;
	}
	currentPage.value = group.pageId;
	await nextTick();

	// Any of the elements of the field will do.
	const element = document.querySelector(`[id*="${props.id}-${name}"]`);
	if (!element) {
		openPage(group.pageId);
		return;
	}
	scrollTo(element, {offset: -50, container: getScrollContainer()});
	focusIn(element.closest('.pkpFormField') ?? element);
}

onMounted(() => {
	const group = root.value.querySelector(`[data-group="${props.startAt}"]`);
	if (group) {
		scrollTo(group, {offset: -50, container: getScrollContainer()});
	}
});

/** That of the side modal on top. In a narrow window it is the parent that scrolls. */
function getScrollContainer() {
	const last = [
		...document.querySelectorAll('div.pkp-modal-scroll-container'),
	].at(-1);
	return [last, last?.parentElement].find(
		(element) => element && getComputedStyle(element).overflowY !== 'visible',
	);
}

/** Where something is wrong with the field, if possible */
function focusIn(field) {
	const inputs =
		'input:not([type="hidden"]), select, textarea, button, [contenteditable="true"]';
	const target =
		field.querySelector('[aria-invalid="true"]') ??
		// Rich text is edited in a document of its own.
		field.querySelector('iframe')?.contentDocument?.body ??
		(field.matches(inputs) ? field : field.querySelector(inputs));

	target?.focus({preventScroll: true});
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpForm {
	position: relative;
}

.pkpForm__pageNav {
	float: inline-start;
	padding-inline-end: 1rem;
	width: 20%;

	+ .pkpFormPages {
		margin-inline-start: 20%;
	}

	&:after {
		position: absolute;
		content: '';
		top: 0;
		bottom: 0;
		inset-inline-start: 20%;
		border-inline-start: @bg-border-light;
	}
}

.pkpForm__pageNavList {
	margin: 0;
	padding: 1rem;
	list-style: none;
}

.pkpForm__pageNavListItem {
	position: relative;
	font-size: @font-sml;
	line-height: 1.5em;

	+ .pkpForm__pageNavListItem {
		margin-top: 1em;
	}

	span {
		position: absolute;
		top: 50%;
		inset-inline-start: 100%;
		transform: translate(50%, -50%);
	}
}

.pkpForm__pageNavPage {
	display: inline-block;
	margin: 0;
	padding: 0;
	border: none;
	background: transparent;
	box-shadow: none;
	text-align: start;
	color: @primary;
	cursor: pointer;
}

.pkpForm__pageNavPage--current {
	font-weight: @bold;
}

.pkpFormPage {
	display: none;
}

.pkpFormPage--current {
	display: block;
	position: relative;
}
</style>
