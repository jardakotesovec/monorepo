<template>
	<component :is="isGroup ? 'fieldset' : 'div'" class="pkpFormField">
		<component
			:is="isGroup ? 'legend' : 'div'"
			v-if="!isLabelInside"
			:class="isGroup ? 'pkpFormField__legend' : 'pkpFormField__heading'"
		>
			<FieldHeading
				:field="field"
				:is-group="isGroup"
				:control-id="controlId"
				:label-id="labelId"
				@label-click="$emit('label-click')"
			/>
		</component>
		<div
			v-if="field.description"
			:id="field.descriptionId"
			v-strip-unsafe-html="field.description"
			class="pkpFormField__description semantic-defaults"
		/>
		<div class="pkpFormField__control" :class="controlClass">
			<slot />
		</div>
		<FieldError
			v-if="field.isInvalid"
			:id="field.errorId"
			:messages="field.errors"
		/>
	</component>
</template>

<script setup>
import FieldError from './FieldError.vue';
import FieldHeading from './FieldHeading.vue';

/** What stands around the input of a field: label, tooltip, description and messages */
defineProps({
	/** From `useField()` */
	field: {type: Object, required: true},
	/** Several inputs with one name: a fieldset with a legend */
	isGroup: Boolean,
	/** The `FieldHeading` is somewhere in the slot. */
	isLabelInside: Boolean,
	/** The input of the label, if it is not that with `field.controlId` */
	controlId: {type: String, default: undefined},
	/** For what is no input: it refers to the label with this id. */
	labelId: {type: String, default: undefined},
	controlClass: {type: [String, Array, Object], default: undefined},
});

defineEmits(['label-click']);
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormField {
	min-width: 0; // a fieldset is as wide as its content otherwise
}

.pkpFormField__heading {
	line-height: @line-sml;
}

.pkpFormField__legend {
	font-weight: @bold;
}

.pkpFormField__description {
	font-size: @font-sml;
	line-height: 1.8em;
}

.pkpFormField__control {
	position: relative;
	margin-top: 0.25rem;
}

// Should be used for any text input and select fields to ensure consistency
.pkpFormField__input {
	display: block;
	max-width: 100%;
	padding: 0 1em;
	height: 2.5rem; // browser-compatibility for select fields
	background-color: @lift;
	font-size: @font-sml;
	line-height: 2.5rem;
	border: @bg-border;
	border-radius: 2px;

	&:hover {
		border-color: @shade;
	}

	&:focus {
		border-color: @primary;
		box-shadow: inset 3px 0 0 @primary;
		outline: 0;
	}

	&:disabled {
		background: @bg-light;
		cursor: not-allowed;
		// Lighter than @text but accessible on @bg-light
		color: rgba(0, 0, 0, 0.65);

		&:hover {
			border-color: @bg-border-color;
		}
	}
}

// :read-only causes unexpected effects on editable fields
// that aren't input or textarea
input.pkpFormField__input:read-only,
textarea.pkpFormField__input:read-only {
	&:extend(.pkpFormField__input:disabled);
}

[dir='rtl'] {
	.pkpFormField__input {
		&:focus {
			box-shadow: inset -3px 0 0 @primary;
		}
	}
}
</style>
