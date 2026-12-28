<template>
	<div class="pkpFormPage" :class="{'pkpFormPage--current': isCurrentPage}">
		<FormGroup
			v-for="group in groupsInPage"
			:key="group.id"
			v-bind="group"
			:fields="fields"
			:errors="errors"
			:primary-locale="primaryLocale"
			:visible-locales="visibleLocales"
			:available-locales="availableLocales"
			:spacing-variant="spacingVariant"
			:form-id="formId"
			:display-only="displayOnly"
			:field-heading-element="fieldHeadingElement"
			@change="(...args) => emit('change', ...args)"
			@set-errors="(errors) => emit('set-errors', errors)"
		/>
		<ButtonRow
			v-if="hasFooter"
			class="pkpFormPage__footer"
			:class="{'!px-0': spacingVariant === 'fullWidth'}"
			aria-live="polite"
		>
			<FormErrors
				v-if="hasErrors && showErrorFooter"
				:errors="errors"
				:fields="fields"
				@show-field="(name) => emit('show-field', name)"
				@show-locale="(locale) => emit('show-locale', locale)"
			/>
			<span role="status" aria-live="polite" aria-atomic="true">
				<transition name="pkpFormPage__status">
					<span v-if="isSaving" class="pkpFormPage__status">
						<Spinner />
						{{ t('common.saving') }}
					</span>
					<span v-else-if="hasRecentSave" class="pkpFormPage__status">
						<Icon icon="Complete" class="h-5 w-5 text-success" :inline="true" />
						{{ t('form.saved') }}
					</span>
				</transition>
			</span>
			<PkpButton
				v-if="cancelButton"
				v-bind="cancelButton"
				:is-warnable="true"
				@click="emit('cancel')"
			>
				{{ cancelButton.label || t('common.cancel') }}
			</PkpButton>
			<PkpButton
				v-if="previousButton"
				v-bind="previousButton"
				@click="emit('previous-page')"
			>
				{{ previousButton.label }}
			</PkpButton>
			<PkpButton
				v-if="draftButton"
				:is-disabled="isSaving"
				@click="emit('save-draft', draftButton.save)"
			>
				{{ draftButton.label }}
			</PkpButton>
			<PkpButton
				v-if="submitButton"
				v-bind="submitButton"
				:disabled="
					isSaving || !canSubmit || (isLastPage && hasErrors && !canTryAgain)
				"
				@click="emit('page-submitted')"
			>
				{{ submitButton.label }}
			</PkpButton>
		</ButtonRow>
	</div>
</template>

<script setup>
import {computed, onUnmounted, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import ButtonRow from '@/components/ButtonRow/ButtonRow.vue';
import Icon from '@/components/Icon/Icon.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import FormErrors from './FormErrors.vue';
import FormGroup from './FormGroup.vue';
import {shouldShowGroup} from './formHelpers';

const props = defineProps({
	id: {type: String, required: true},
	/** `{label}`, saves the form or opens the next page */
	submitButton: {type: Object, default: null},
	/** `{label}` */
	previousButton: {type: Object, default: null},
	/** `{label}` */
	cancelButton: {type: Object, default: null},
	/** Saves what is there so far: `{label, save}`, where `save(values)` returns `{data, validationError}` */
	draftButton: {type: Object, default: null},

	// See Form
	formId: {type: String, required: true},
	groups: {type: Array, required: true},
	fields: {type: Array, required: true},
	errors: {type: Object, required: true},
	primaryLocale: {type: String, default: undefined},
	visibleLocales: {type: Array, default: () => []},
	availableLocales: {type: Array, default: () => []},
	canSubmit: {type: Boolean, default: true},
	showErrorFooter: {type: Boolean, default: true},
	spacingVariant: {type: String, default: 'default'},
	displayOnly: Boolean,
	fieldHeadingElement: {type: String, default: undefined},

	isCurrentPage: Boolean,
	isLastPage: Boolean,
	/** The errors that are left may be solved, only the server can tell. */
	canTryAgain: Boolean,
	isSaving: Boolean,
	lastSaveTimestamp: {type: Number, default: -1},
});

const emit = defineEmits([
	'cancel',
	/** See `fieldEmits` in useField.js */
	'change',
	'page-submitted',
	'previous-page',
	/** With `save` of the `draftButton` */
	'save-draft',
	'set-errors',
	/** With the name of the field */
	'show-field',
	/** With the code of the language */
	'show-locale',
]);
const {t} = useLocalize();

const groupsInPage = computed(() =>
	props.groups.filter(
		(group) =>
			group.pageId === props.id && shouldShowGroup(group, props.fields),
	),
);

const hasErrors = computed(() => Object.keys(props.errors).length > 0);

const hasFooter = computed(
	() => props.previousButton || props.submitButton || hasErrors.value,
);

/** "Saved" is there for some seconds. */
const hasRecentSave = ref(false);
let timeout = null;
watch(
	() => props.lastSaveTimestamp,
	() => {
		hasRecentSave.value = true;
		clearTimeout(timeout);
		timeout = setTimeout(() => (hasRecentSave.value = false), 5000);
	},
);
onUnmounted(() => clearTimeout(timeout));
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormPage__footer {
	display: flex;
	justify-content: flex-end;
	gap: 0.5rem;
	border-top: @bg-border-light;
	padding: 1rem;

	> .pkpButton {
		white-space: nowrap;
		flex-shrink: 0;
	}
}

.pkpFormPage__buttons {
	display: flex;
	justify-content: space-between;
	gap: 0.5rem;
}

.pkpFormPage__status {
	font-size: @font-tiny;
	transition: all 0.3s;
	white-space: nowrap;
	flex-shrink: 0;

	.pkpSpinner {
		margin-inline-end: 0.25rem;
	}
}

.pkpFormPage__status-enter-from {
	transform: translateY(0.5rem);
	opacity: 0;
}

.pkpFormPage__status-leave-to {
	transform: translateY(-0.5rem);
	opacity: 0;
}

// When forms appear in a dropdown
.pkpDropdown .pkpFormPage__footer {
	padding: 0.5rem;
	border-top: none;
}
</style>
