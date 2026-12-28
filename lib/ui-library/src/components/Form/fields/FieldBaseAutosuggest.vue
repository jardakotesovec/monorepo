<template>
	<FieldFrame
		:field="field"
		:is-label-inside="isLabelInline"
		class="pkpAutosuggest"
		:class="{'pkpAutosuggest--disabled': isDisabled}"
		control-class="pkpAutosuggest__control"
	>
		<div class="relative">
			<div
				:id="field.getId('selected')"
				class="pkpAutosuggest__inputWrapper pkpFormField__input"
				:class="{
					'pkpAutosuggest__inputWrapper--multilingual': field.hasLanguages,
					'pkpAutosuggest__inputWrapper--focus': isFocused,
				}"
				@click="autosuggest.focus()"
			>
				<div v-if="isLabelInline" class="pkpFormField__heading">
					<FieldHeading :field="field" />
				</div>
				<Autosuggest
					:id="field.getId('autosuggest')"
					ref="autosuggest"
					v-model:input-value="search"
					:suggestions="newSuggestions"
					:selected-label="selectedLabel ?? t('common.selectedPrefix')"
					:current-selected="currentSelected"
					:is-disabled="isDisabled"
					:input-id="field.controlId"
					:described-by="describedBy"
					:allow-custom="!!makeItem"
					:separator="separator"
					@select-suggestion="select"
					@deselect="deselect"
					@focus-changed="(state) => (isFocused = state)"
				>
					<template v-if="$slots['input-slot']" #input-slot>
						<slot name="input-slot"></slot>
					</template>
					<template v-if="$slots.option" #option="{suggestion}">
						<slot name="option" :suggestion="suggestion"></slot>
					</template>
				</Autosuggest>
				<span class="pkpAutosuggest__endslot">
					<slot name="end"></slot>
				</span>
			</div>
			<FieldProgress :field="field" />
		</div>
		<div v-if="shownVocabularies.length" class="mt-2 flex gap-x-2">
			<PkpButton
				v-for="vocabulary in shownVocabularies"
				:key="vocabulary.addButtonLabel"
				@click="openVocabulary(vocabulary)"
			>
				{{ vocabulary.addButtonLabel }}
			</PkpButton>
		</div>
	</FieldFrame>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import Autosuggest from './Autosuggest.vue';
import {autosuggestProps, splitText} from './autosuggestProps.js';
import VocabularyModal from './VocabularyModal/VocabularyModal.vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldHeading from '@/components/Form/FieldHeading.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, useField} from '@/components/Form/useField';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';

/**
 * Options that are searched and chosen. Where they come from is the matter of the
 * component around it, which answers the event `search` with other `suggestions`.
 */
const props = defineProps({
	...autosuggestProps,
	/** `[{value, label, identifier, extraItems}]` for what is typed */
	suggestions: {type: Array, default: () => []},
	/** Makes `{value, label}` of a text that is not among the suggestions. Without it only these can be chosen. */
	makeItem: {type: Function, default: undefined},
	/** A character that ends an option as Enter does, for those who write a list */
	separator: {type: String, default: ''},
	/** Finds `{value, label}` for a value that did not come from here, e.g. after the form was saved */
	findItem: {type: Function, default: undefined},
});
const emit = defineEmits([
	...fieldEmits,
	/** With what is typed */
	'search',
]);
const field = useField(props, emit);
const {t} = useLocalize();

const autosuggest = ref(null);
const isFocused = ref(false);
const search = ref('');
watch(search, (text) => emit('search', text));

const describedBy = computed(() =>
	[field.getId('selected'), field.describedBy].filter(Boolean).join(' '),
);

const currentSelected = computed(
	() =>
		(props.isMultilingual ? props.selected[props.localeKey] : props.selected) ??
		[],
);

/** Values can be objects, e.g. those of keywords. */
const isSame = (a, b) => JSON.stringify(a) === JSON.stringify(b);

const newSuggestions = computed(() =>
	props.suggestions.filter(
		({value}) =>
			!currentSelected.value.some((selected) => isSame(selected.value, value)),
	),
);

function setSelected(selected) {
	emit('change', props.name, 'selected', selected, props.localeKey);
	field.currentValue = selected.map(({value}) => value);
}

/** Without a suggestion it is the text that was typed. */
function select(suggestion) {
	const items = suggestion
		? [suggestion]
		: splitText(search.value, props.separator).map((text) =>
				props.makeItem?.(text),
			);
	const added = items.filter(Boolean);
	if (added.length) {
		setSelected([...currentSelected.value, ...added]);
		search.value = '';
	}
}

function deselect({value}) {
	setSelected(
		currentSelected.value.filter((selected) => !isSame(selected.value, value)),
	);
}

watch(
	() => field.currentValue,
	(value) => {
		// Something empty can come from the API as a string.
		const values = Array.isArray(value) ? value : [];
		const known = currentSelected.value.map(({value}) => value);
		if (props.findItem && !isSame(values, known)) {
			setSelected(values.map(props.findItem).filter(Boolean));
		}
	},
	{flush: 'post'},
);

const shownVocabularies = computed(() =>
	props.vocabularies.filter(
		({locale}) => !props.isMultilingual || locale === props.localeKey,
	),
);

function openVocabulary({modalComponent = VocabularyModal, ...vocabulary}) {
	const {openSideModal} = useModal();

	openSideModal(modalComponent, {
		initiallySelectedItems: currentSelected.value,
		...vocabulary,
		onSaveChanges: setSelected,
	});
}
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpAutosuggest {
	position: relative;
}

.pkpAutosuggest__control {
	width: 100%;
}

// Copy of .pkpFormField:focus
.pkpAutosuggest__inputWrapper--focus {
	border-color: @primary;
	box-shadow: inset 3px 0 0 @primary;
}

.pkpAutosuggest__inputWrapper {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	height: auto;
	padding-top: 0.25rem;
	padding-bottom: 0.25rem;
}

.pkpAutosuggest__inputWrapper--multilingual {
	padding-inline-start: 3rem;
}

.pkpAutosuggest .multilingualProgress {
	position: absolute;
	top: 0;
	inset-inline-start: 0;
	bottom: 0;

	button {
		position: absolute;
		top: 0;
		bottom: 0;
		inset-inline-start: 0;
		width: 2.5rem;
		border-inline-end: @bg-border;

		&:focus {
			outline: 0;
			border-color: @primary;
			box-shadow: inset 0 -3px 0 @primary;
		}
	}
}

.pkpAutosuggest__inputWrapper:hover + .multilingualProgress button {
	border-color: @shade;
}

.pkpAutosuggest__inputWrapper--focus + .multilingualProgress button {
	border-color: @primary;
}

// Disabled input field
.pkpAutosuggest--disabled {
	.pkpBadge {
		border-color: @bg-border-color;
		padding-inline-end: 1em;
	}

	// Copy of .pkpFormField:disabled
	.pkpAutosuggest__inputWrapper {
		cursor: not-allowed;

		&:hover {
			border-color: @bg-border-color;
		}
	}
}

// Inline label
.pkpAutosuggest__control {
	.pkpFormField__heading {
		margin-inline-end: 0.5rem;
		margin-inline-start: -0.5rem;
	}
}

.pkpAutosuggest__endslot {
	margin-inline-start: auto;
}

[dir='rtl'] {
	.pkpAutosuggest__inputWrapper--focus {
		box-shadow: inset -3px 0 0 @primary;
	}
}
</style>
