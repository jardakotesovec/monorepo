<template>
	<div
		class="relative"
		:class="{
			'cursor-not-allowed': autoSuggestProps.isDisabled,
		}"
	>
		<div class="relative mt-1 w-full">
			<div
				:id="autosuggestContainerId"
				class="flex h-auto flex-wrap items-center rounded-[2px] border border-light bg-secondary px-4 py-1 text-lg-normal hover:border-dark"
				:class="{
					'border-primary shadow-[inset_3px_0_0_var(--color-primary)]':
						isFocused,
					'rtl:shadow-[inset_-3px_0_0_var(--color-primary)]': isFocused,
				}"
				@click="autosuggest.focus()"
			>
				<Autosuggest
					ref="autosuggest"
					v-bind="autoSuggestProps"
					@update:input-value="updateInputValue"
					@select-suggestion="handleSelect"
					@deselect="handleDeselect"
					@focus-changed="changeFocus"
				>
					<template #input-slot>
						<Icon icon="ROR" class="ms-2 h-auto w-6" :inline="true" />
					</template>
					<template #custom-option="{text}">
						<em>{{ t('user.affiliations.useTypedName', {name: text}) }}</em>
					</template>
					<template #option="{suggestion}">
						{{ suggestion.label }}&nbsp;
						<sub class="opacity-75">{{ suggestion.country }}</sub>
						<Icon
							v-if="suggestion.hasSlot"
							icon="ROR"
							class="ms-2 h-auto w-6"
							:inline="true"
						/>
						<a
							v-if="suggestion.hasSlot"
							:href="suggestion.href"
							target="_blank"
							rel="noopener noreferrer"
							class="ms-auto flex"
							@mousedown.stop=""
						>
							<span class="sr-only">
								{{ t('common.openLinkNewTab', {}) }}
							</span>
							<Icon
								icon="OpenNewTab"
								class="h-5 w-5 text-primary"
								:inline="true"
							/>
						</a>
					</template>
				</Autosuggest>
			</div>
			<p role="status" class="text-sm-normal">{{ error }}</p>
		</div>
	</div>
</template>

<script setup>
import {ref, watch, computed, useId} from 'vue';
import Autosuggest from './Autosuggest.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';

const {t} = useLocalize();

const props = defineProps({
	filterIds: {
		type: Array,
		default: () => [],
	},
	/** For the label of the input */
	inputId: {type: String, default: undefined},
});

const autosuggestContainerId = useId();
const currentSelected = ref([]);
const inputValue = ref('');
const autosuggest = ref(null);
const isFocused = ref(false);
const error = ref('');
const url = 'https://api.ror.org/v2/organizations';
const queryParams = computed(() => ({
	query: inputValue.value,
}));
const noLangCode = 'no_lang_code';

const {
	data: suggestions,
	isLoading,
	fetch: fetchSuggestions,
} = useFetch(url, {
	query: queryParams,
	debouncedMs: 400,
	// The name can be typed without the suggestions, so no window gets in the way.
	onError: ({status}) => {
		error.value =
			{
				410: t('user.affiliations.error.rorApiDeprecated'),
				429: t('user.affiliations.error.rorApiRateLimited'),
			}[status] ?? t('user.affiliations.error.rorApiUnavailable');
		return true;
	},
});

const staticProps = {
	id: 'default-autosuggest-autosuggest',
	selectedLabel: t('common.selectedPrefix'),
	isMultiple: false,
	describedBy: autosuggestContainerId,
	allowCustom: true,
	keepText: true,
};

const autoSuggestProps = computed(() => ({
	...staticProps,
	inputId: props.inputId,
	suggestions: error.value ? [] : mappedSuggestions.value,
	currentSelected: currentSelected.value,
	isLoading: isLoading.value,
}));

const mappedSuggestions = computed(() => {
	const items = suggestions.value?.items ?? [];
	return items
		.filter((item) => !props.filterIds?.includes(item.id))
		.map((item) => {
			return mapSuggestion(item);
		});
});

function mapSuggestion(item) {
	const displayLocale =
		item.names?.find((i) => i.types.includes('ror_display'))?.lang !== null
			? item.names?.find((i) => i.types.includes('ror_display'))?.lang
			: noLangCode;

	let names = {};
	item.names?.forEach((name) => {
		if (name.types.includes('label') || name.types.includes('ror_display')) {
			const locale = name.lang !== null ? name.lang : noLangCode;
			names[locale] = name.value;
		}
	});

	return {
		value: {
			id: null,
			ror: item.id,
			displayLocale: displayLocale,
			isActive: item.status === 'active' ? 1 : 0,
			name: names,
			_href: null,
		},
		label: names[displayLocale],
		hasSlot: true,
		href: item.id,
		country: item.locations?.[0]?.geonames_details.country_name ?? '',
	};
}

watch(queryParams, () => {
	error.value = '';
	if (inputValue.value.length > 3) {
		fetchSuggestions();
	}
});

function updateInputValue(value) {
	inputValue.value = value;
}

function changeFocus(focused) {
	isFocused.value = focused;
}

function handleSelect(suggestion) {
	let nextSuggestion = suggestion;

	if (!nextSuggestion) {
		if (!inputValue.value) {
			return;
		}

		nextSuggestion = {
			value: inputValue.value,
			label: inputValue.value,
		};
	} else if (typeof nextSuggestion === 'string') {
		nextSuggestion = {
			value: nextSuggestion,
			label: nextSuggestion,
		};
	}

	if (currentSelected.value?.[0]?.value !== nextSuggestion.value) {
		currentSelected.value = [nextSuggestion];
	}
}

function handleDeselect(item) {
	currentSelected.value = currentSelected.value.filter(
		(selected) => selected.value !== item.value,
	);
}

defineExpose({
	currentSelected,
	/** What is typed and not chosen */
	inputValue,
});
</script>
