<template>
	<div
		class="pkpFormGroup -pkpClearfix"
		:data-group="id"
		:class="{'!p-0': spacingVariant === 'fullWidth'}"
		:role="label && 'group'"
		:aria-labelledby="label && `${groupId}_label`"
		:aria-describedby="description && `${groupId}_description`"
	>
		<div v-if="label || groupComponent" class="pkpFormGroup__heading">
			<component
				:is="groupComponent.component"
				v-if="groupComponent"
				:group-id="groupId"
				v-bind="groupComponent.props"
			/>
			<button
				v-else-if="isFolded"
				:id="`${groupId}_label`"
				type="button"
				class="flex items-center gap-x-1 text-start text-2xl-bold font-bold"
				:aria-expanded="isOpen"
				:aria-controls="`${groupId}_fields`"
				@click="isUnfolded = !isUnfolded"
			>
				{{ (isOpen && unfoldedLabel) || label }}
				<Icon
					:icon="isOpen ? 'ChevronUp' : 'ChevronDown'"
					class="h-5 w-5 shrink-0"
				/>
			</button>
			<FormGroupHeader
				v-else
				:group-id="groupId"
				:label="label"
				:description="description"
			/>
		</div>
		<div v-show="isOpen" :id="`${groupId}_fields`" class="pkpFormGroup__fields">
			<template v-for="field in fieldsInGroup" :key="field.name">
				<div
					v-if="field.isMultilingual"
					class="pkpFormGroup__localeGroup -pkpClearfix"
					:class="{'mt-6 first:mt-0': displayOnly}"
				>
					<div
						v-for="locale in availableLocales"
						:key="locale.key"
						class="pkpFormGroup__locale"
						:class="{
							'pkpFormGroup__locale--isVisible': visibleLocales.includes(
								locale.key,
							),
						}"
					>
						<component
							:is="getDisplay(field)"
							v-if="displayOnly"
							:field="getFieldInLocale(field, locale)"
							:heading-element="fieldHeadingElement"
							:display-locale="locale.key"
							v-bind="field.componentProps"
						/>
						<component
							:is="FIELDS[field.component] ?? field.component"
							v-else
							v-bind="{...getFieldProps(field), localeKey: locale.key}"
							@change="(...args) => emit('change', ...args)"
							@set-errors="setFieldErrors"
						/>
					</div>
				</div>
				<div v-else-if="displayOnly" class="mt-6 first:mt-0">
					<component
						:is="getDisplay(field)"
						:field="field"
						:heading-element="fieldHeadingElement"
						v-bind="field.componentProps"
					/>
				</div>
				<component
					:is="FIELDS[field.component] ?? field.component"
					v-else
					v-bind="getFieldProps(field)"
					@change="(...args) => emit('change', ...args)"
					@set-errors="setFieldErrors"
				/>
			</template>
		</div>
	</div>
</template>

<script setup>
import {computed, ref, useId} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import FormGroupHeader from './FormGroupHeader.vue';
import {DISPLAYS, FIELDS} from './fieldComponents.js';
import {setMessages, shouldShowFieldWithinGroup} from './formHelpers';

const props = defineProps({
	id: {type: String, required: true},
	label: {type: String, default: undefined},
	description: {type: String, default: undefined},
	/** The page of the form in which the group is */
	pageId: {type: String, default: undefined},
	/** At the start only the label is there, which opens the group. */
	isFolded: Boolean,
	/** The label while such a group is open, if it is another one */
	unfoldedLabel: {type: String, default: undefined},
	/** Instead of the label: `{component, props}` */
	groupComponent: {type: Object, default: null},
	/** As for a field, see useField.js */
	showWhen: {type: [String, Array], default: undefined},

	// See Form
	formId: {type: String, required: true},
	fields: {type: Array, required: true},
	errors: {type: Object, required: true},
	primaryLocale: {type: String, default: undefined},
	visibleLocales: {type: Array, default: () => []},
	availableLocales: {type: Array, default: () => []},
	spacingVariant: {
		type: String,
		default: 'default',
		validator: (variant) => ['default', 'fullWidth'].includes(variant),
	},
	displayOnly: Boolean,
	fieldHeadingElement: {type: String, default: undefined},
});

const emit = defineEmits([
	/** See `fieldEmits` in useField.js */
	'change',
	/** With all messages of the form */
	'set-errors',
]);

const groupId = useId();

const fieldsInGroup = computed(() =>
	props.fields.filter(
		(field) =>
			field.groupId === props.id &&
			shouldShowFieldWithinGroup(field, props.fields) &&
			!(props.displayOnly && field.hideOnDisplay),
	),
);

/** What is wrong has to be seen. */
const isUnfolded = ref(!props.isFolded);
const isOpen = computed(
	() =>
		isUnfolded.value ||
		fieldsInGroup.value.some(({name}) => name in props.errors),
);

const getFieldProps = (field) => ({
	...(field.componentProps || field),
	allErrors: props.errors,
	formId: props.formId,
	primaryLocale: props.primaryLocale,
	locales: props.availableLocales,
});

const getDisplay = ({component, componentProps}) =>
	componentProps ? component : (DISPLAYS[component] ?? DISPLAYS['field-text']);

/** The columns of the other languages are headed by the name of the language, as the fields are. */
const getFieldInLocale = (field, {key, label}) =>
	key === props.primaryLocale ? field : {...field, label};

function setFieldErrors(name, messages, localeKey) {
	// Changed in place: when several fields go away at once, each of them comes here
	// before the form has passed on what the one before has changed.
	const errors = setMessages(props.errors, name, messages, localeKey);
	emit('set-errors', {...errors});
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormGroup {
	position: relative;
	margin: 0;
	padding: 2rem;
	border: none;

	+ .pkpFormGroup {
		border-top: @bg-border-light;
	}
}

.pkpFormGroup__heading {
	float: inline-start;
	width: 30%;
	padding-inline-end: 1.5rem;
	line-height: @line-sml;

	+ .pkpFormGroup__fields {
		float: inline-end;
		width: 70%;
		padding-inline-start: 1.5rem;
	}
}

.pkpFormGroup .pkpFormField + .pkpFormField,
.pkpFormGroup .pkpFormField + .pkpFormGroup__localeGroup,
.pkpFormGroup .pkpFormGroup__localeGroup + .pkpFormField,
.pkpFormGroup .pkpFormGroup__localeGroup + .pkpFormGroup__localeGroup {
	margin-top: 1.5rem;
}

.pkpFormGroup__locale {
	display: none;
}

.pkpFormGroup__locale--isVisible {
	display: block;
}

// When multiple locales are being displayed at once
.pkpForm--hasManyVisibleLocales {
	.pkpFormGroup__heading {
		float: none;
		padding-inline-end: 0;
		margin-bottom: 2rem;
		width: 100%;
		max-width: 35em;

		+ .pkpFormGroup__fields {
			float: none;
			width: 100%;
			padding-inline-start: 0;
		}
	}

	.pkpFormGroup__locale--isVisible {
		float: inline-start;
		width: 50%;
		padding-inline-end: 1.5rem;

		~ .pkpFormGroup__locale--isVisible {
			padding-inline-end: 0;
			padding-inline-start: 1.5rem;
		}
	}
}

// One below the other where there is no place side by side
@media (max-width: 639px) {
	.pkpFormGroup {
		padding: 1.5rem 1rem;
	}

	.pkpFormGroup__heading,
	.pkpFormGroup__heading + .pkpFormGroup__fields {
		float: none;
		width: 100%;
		padding-inline: 0;
	}

	.pkpFormGroup__heading {
		margin-bottom: 1.5rem;
	}

	.pkpForm--hasManyVisibleLocales .pkpFormGroup__locale--isVisible {
		float: none;
		width: 100%;
		padding-inline-end: 0;

		~ .pkpFormGroup__locale--isVisible {
			margin-top: 1.5rem;
			padding-inline-start: 0;
		}
	}
}

// When forms appear in a dropdown
.pkpDropdown .pkpFormGroup {
	padding: 0.5rem;
}
</style>
