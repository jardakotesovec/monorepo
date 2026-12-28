<template>
	<div class="pkpSearch">
		<label>
			<span class="-screenReader">{{ searchLabel || t('common.search') }}</span>
			<input
				:id="inputId"
				ref="input"
				type="search"
				class="pkpSearch__input"
				:value="searchPhrase"
				:placeholder="searchLabel || t('common.search')"
				@keydown.enter.prevent="
					emit('search-phrase-changed', $event.target.value)
				"
			/>
			<span class="pkpSearch__icons">
				<Icon
					icon="Search"
					class="absolute left-2/4 top-2/4 h-5 w-5 -translate-x-1/2 -translate-y-1/2 transform text-primary"
				/>
			</span>
		</label>
		<button
			v-if="searchPhrase"
			class="absolute end-0 top-0 h-full w-8 text-negative hover:bg-negative hover:text-on-dark focus:bg-negative focus:text-on-dark"
			:aria-controls="inputId"
			@click.prevent="clear"
		>
			<Icon icon="Cancel" class="relative bottom-[2px] h-4 w-4" />
			<span class="-screenReader">{{ t('common.clearSearch') }}</span>
		</button>
	</div>
</template>

<script setup>
import {nextTick, useId, useTemplateRef} from 'vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** What is searched for now */
	searchPhrase: {type: String, default: ''},
	/** Instead of "Search" */
	searchLabel: {type: String, default: ''},
});
const emit = defineEmits([
	/** With what was entered, or an empty text */
	'search-phrase-changed',
]);
const {t} = useLocalize();

const inputId = useId();
const input = useTemplateRef('input');

async function clear() {
	emit('search-phrase-changed', '');
	await nextTick();
	input.value.focus();
}
</script>

<style lang="less">
@import '../../styles/_import';

.pkpSearch {
	position: relative;
	width: 18rem;
	max-width: 100%;
}

.pkpSearch__input {
	display: block;
	box-sizing: border-box;
	padding: 0 0.5em;
	padding-inline-start: 3.5em;
	width: 100%;
	height: auto;
	border: 1px solid #777;
	border-radius: @radius;
	font-size: @font-sml;
	line-height: 2rem;
	-webkit-appearance: none; /* Override Safari search input styles */

	&:hover {
		border-color: @primary;

		+ .pkpSearch__icons {
			border-color: @primary;
		}
	}

	&:focus {
		outline: 0;
		border-color: @primary;

		+ .pkpSearch__icons {
			border-color: @primary;
			background: @primary;

			span {
				@apply text-on-dark;
			}
		}
	}
}

.pkpSearch__input::-webkit-search-cancel-button {
	-webkit-appearance: none;
	appearance: none;
}

.pkpSearch__icons {
	position: absolute;
	top: 0;
	inset-inline-start: 0;
	width: 2.5em;
	height: 100%;
	border-inline-end: 1px solid #777;
}
</style>
