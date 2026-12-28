<template>
	<FieldFrame
		:field="field"
		class="pkpFormField--text"
		:class="`pkpFormField--size${size}`"
		:control-class="{
			'pkpFormField__control--hasMultilingualIndicator': field.hasLanguages,
		}"
	>
		<input
			:id="field.controlId"
			ref="input"
			v-model="value"
			class="pkpFormField__input pkpFormField--text__input"
			:type.attr="inputType"
			:aria-label="ariaLabel"
			:name="field.inputName"
			:aria-describedby="field.describedBy"
			:aria-invalid="field.isInvalid"
			:disabled="disabled || isLocked"
			:required="field.isRequiredNow"
			:style="prefix && {direction: 'ltr', paddingInlineStart: prefixSpace}"
			:autocomplete="autocomplete"
			:maxlength="maxLength"
			@input="checkInput"
			@blur="checkInput"
		/>
		<span
			v-if="prefix"
			ref="prefixElement"
			v-strip-unsafe-html="prefix"
			class="pkpFormField__inputPrefix"
			@click="input.focus()"
		/>
		<FieldProgress :field="field" />
		<PkpButton
			v-if="isLocked"
			class="pkpFormField--text__optIntoEdit"
			@click="isLocked = false"
		>
			{{ optIntoEditLabel }}
		</PkpButton>
	</FieldFrame>
</template>

<script setup>
import {computed, ref} from 'vue';
import {useResizeObserver} from '@vueuse/core';
import PkpButton from '@/components/Button/Button.vue';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import FieldProgress from '@/components/Form/FieldProgress.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import {t} from '@/utils/i18n';

const props = defineProps({
	...fieldProps,
	/** The attribute `type` of the input */
	inputType: {type: String, default: 'text'},
	/** The value can be changed only after a click on a button with `optIntoEditLabel`. */
	optIntoEdit: Boolean,
	optIntoEditLabel: {type: String, default: ''},
	size: {
		type: String,
		default: 'normal',
		validator: (size) => ['small', 'normal', 'large'].includes(size),
	},
	/** What stands before the text, e.g. the first part of an address. Can have HTML code. */
	prefix: {type: String, default: ''},
	/** The name of a field without a label, such as one in a table */
	ariaLabel: {type: String, default: undefined},
	disabled: Boolean,
	maxLength: {type: Number, default: undefined},
	/** Everything becomes a capital letter. */
	isUppercase: Boolean,
	/** The attribute `autocomplete` of the input */
	autocomplete: {type: String, default: undefined},
	/** Set by this component while no number is there, but something like "8e". The form is not saved then, see validateForm(). */
	unfinished: {type: String, default: null},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

const input = ref(null);
const isLocked = ref(props.optIntoEdit);

/**
 * As an attribute, `type` tells v-model nothing of numbers. Else it would empty
 * the box when somebody leaves it with something that is none.
 */
const value = computed({
	get: () => field.currentValue,
	set: (typed) => {
		if (props.inputType === 'number' && typed !== '') {
			field.currentValue = Number(typed);
		} else {
			field.currentValue = props.isUppercase ? typed.toUpperCase() : typed;
		}
	},
});

/** The value of "8e" is '' for the browser, as if somebody had taken the number away. */
function checkInput({target}) {
	const unfinished = target.validity.badInput ? t('validator.integer') : null;
	if (unfinished !== props.unfinished) {
		emit('change', props.name, 'unfinished', unfinished);
	}
}

/** The text starts after the prefix, which is as wide as its letters. */
const prefixElement = ref(null);
const prefixSpace = ref('');
useResizeObserver(prefixElement, () => {
	const {offsetLeft, offsetWidth} = prefixElement.value;
	prefixSpace.value = `${offsetLeft + offsetWidth}px`;
});
</script>

<style lang="less">
@import '../../../styles/_import';

.pkpFormField--text {
	position: relative;
}

.pkpFormField--text__input {
	// The text runs as its language does, whatever the direction of the interface.
	unicode-bidi: plaintext;
	width: 20em;
	display: inline-block;
}

.pkpFormField__inputPrefix {
	position: absolute;
	top: 0;
	left: 1rem; // an address begins on the left in all languages
	height: 2.5rem;
	line-height: 2.5rem;
	font-size: 0.9em;
	color: @text-light;
	// Some space to type is left in a narrow window.
	max-width: calc(100% - 8rem);
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.pkpFormField__control--hasMultilingualIndicator {
	.pkpFormField--text__input {
		padding-inline-start: 3rem;
	}

	.pkpFormField__inputPrefix {
		inset-inline-start: 3rem;
	}
}

.pkpFormField--text .multilingualProgress {
	position: absolute;
	top: 0;
	inset-inline-start: 0;

	button {
		position: absolute;
		top: 0;
		bottom: 0;
		inset-inline-start: 0;
		width: 2.5rem;
		height: 2.5rem;
		border: 1px solid transparent;
		border-inline-end: @bg-border;

		&:focus {
			outline: 0;
			border-color: @primary;
			box-shadow: inset 0 -3px 0 @primary;
		}
	}
}

.pkpFormField--text__input:hover ~ .multilingualProgress button {
	border-color: @shade;
}

.pkpFormField--text__input:focus ~ .multilingualProgress button {
	border-color: @primary;
}

.pkpFormField--text__optIntoEdit {
	margin-inline-start: 0.25rem;
	height: 2.5rem; // Match input height
}

.pkpFormField--sizesmall {
	.pkpFormField--text__input {
		width: 10em;
	}
}

.pkpFormField--sizelarge {
	.pkpFormField--text__input {
		width: 100%;
	}

	.pkpFormField--text__optIntoEdit {
		margin-inline-start: 0;
		margin-top: 0.25rem;
		height: inherit;
	}
}
</style>
