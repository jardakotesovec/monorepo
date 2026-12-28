<template>
	<FieldFrame :field="field" class="pkpFormField--date">
		<input
			:id="field.controlId"
			v-model="field.currentValue"
			type="date"
			:name="field.inputName"
			:aria-describedby="field.describedBy"
			:aria-invalid="field.isInvalid"
			:disabled="disabled"
			:required="field.isRequiredNow"
			:min="toDate(min)"
			:max="toDate(max)"
			class="pkpFormField__input"
			@input="checkInput"
			@keyup="checkInput"
			@blur="checkInput"
		/>
	</FieldFrame>
</template>

<script setup>
import {DateTime} from 'luxon';
import FieldFrame from '@/components/Form/FieldFrame.vue';
import {fieldEmits, fieldProps, useField} from '@/components/Form/useField';
import {t} from '@/utils/i18n';

const props = defineProps({
	...fieldProps,
	/** `yesterday`, `today`, `tomorrow` or YYYY-MM-DD */
	min: {type: String, default: null},
	/** `yesterday`, `today`, `tomorrow` or YYYY-MM-DD */
	max: {type: String, default: null},
	disabled: Boolean,
	/** Set by this component while only a part of the date is there. The form is not saved then, see validateForm(). */
	unfinished: {type: String, default: null},
});
const emit = defineEmits(fieldEmits);
const field = useField(props, emit);

/** The value of a date without its month is '', as if somebody had taken it away. */
function checkInput({target}) {
	const unfinished = target.validity.badInput ? t('validator.date') : null;
	if (unfinished !== props.unfinished) {
		emit('change', props.name, 'unfinished', unfinished);
	}
}

const DAYS_FROM_TODAY = {yesterday: -1, today: 0, tomorrow: 1};

function toDate(day) {
	return day in DAYS_FROM_TODAY
		? DateTime.now().plus({days: DAYS_FROM_TODAY[day]}).toISODate()
		: day;
}
</script>
