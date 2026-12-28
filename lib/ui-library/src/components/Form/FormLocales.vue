<template>
	<div class="pkpFormLocales">
		<button
			v-for="locale in locales.slice(1)"
			:key="locale.key"
			class="pkpFormLocales__locale"
			type="button"
			:aria-pressed="visible.includes(locale.key)"
			:class="{
				'pkpFormLocales__locale--isActive': visible.includes(locale.key),
			}"
			@click.prevent="toggleLocale(locale.key)"
		>
			{{ locale.label }}
		</button>
		<span class="pkpFormLocales__locale pkpFormLocales__locale--isPrimary">
			{{ primaryLocale.label }}
		</span>
	</div>
</template>

<script setup>
import {computed} from 'vue';

const props = defineProps({
	/** `[{key, label}]`, the first one is that of the journal, the submission or the site */
	locales: {type: Array, required: true},
	/** The languages that are shown now */
	visible: {type: Array, required: true},
});
const emit = defineEmits([
	/** With the languages to show */
	'update-locales',
]);

const primaryLocale = computed(() => props.locales[0]);

/** The first language is always there, and one other beside it. */
function toggleLocale(key) {
	emit(
		'update-locales',
		props.visible.includes(key)
			? [primaryLocale.value.key]
			: [primaryLocale.value.key, key],
	);
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpFormLocales {
	position: relative;
	padding: 0 1rem;
	border-bottom: @bg-border-light;
	background: @lift;
	text-align: end;
	z-index: 1;
}

.pkpFormLocales__locale {
	position: relative;
	display: inline-block;
	padding: 0.5rem;
	background: #fff;
	border: none;
	font-size: @font-tiny;
	line-height: 2rem;
	color: @primary;
}

button.pkpFormLocales__locale {
	cursor: pointer;
}

.pkpFormLocales__locale--isPrimary {
	padding-inline-end: 0;
	padding-inline-start: 1rem;
	border-inline-start: @bg-border-light;
	font-weight: @bold;
	color: @text-light;
}

.pkpFormLocales__locale--isActive {
	font-weight: @bold;
}

.pkpFormLocales__locale + .pkpFormLocales__locale {
	margin-inline-start: 0.5em;
}

.pkpFormLocales__locale:not(.pkpFormLocales__locale--isPrimary):after,
.pkpFormLocales__locale--isActive:after {
	position: absolute;
	content: '';
	bottom: 0;
	left: 50%;
	width: 25%;
	height: 2px;
	background: transparent;
	transform: translateX(-50%);
	transition: all 0.2s;
}

.pkpFormLocales__locale:not(.pkpFormLocales__locale--isPrimary):hover,
.pkpFormLocales__locale:not(.pkpFormLocales__locale--isPrimary):focus,
.pkpFormLocales__locale--isActive:not(.pkpFormLocales__locale--isPrimary) {
	outline: 0;

	&:after {
		width: 100%;
		background: @primary;
	}
}
</style>
