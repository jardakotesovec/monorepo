<template>
	<div
		:id="`${formId}-${name}`"
		class="pkpFormField pkpFormField--funder"
		role="group"
		:aria-labelledby="labelId"
		:aria-describedby="value ? undefined : descriptionId"
	>
		<div class="pkpFormField__heading">
			<span :id="labelId" class="pkpFormFieldLabel">
				{{ t('submission.funders.funder') }}
			</span>
		</div>
		<div v-if="!value" :id="descriptionId" class="pkpFormField__description">
			{{ t('submission.funders.funder.description') }}
		</div>
		<div class="pkpFormField__control">
			<div v-if="value">
				<div v-if="value.ror">
					<div class="flex items-center text-lg-semibold">
						{{ value.name[primaryLocale] }}
						<Icon icon="ROR" class="ms-2 w-6" :inline="true" />
					</div>
					<a
						:href="value.ror"
						class="block text-lg-semibold"
						target="_blank"
						rel="noopener noreferrer"
					>
						{{ value.ror }}
					</a>
				</div>
				<FieldText
					v-for="{key, label} in value.ror ? [] : supportedFormLocales"
					:key="key"
					:label="
						t('submission.funders.funder.typeTranslationNameInLanguageLabel', {
							language: label,
						})
					"
					:value="value.name[key] ?? ''"
					:name="`name-${key}`"
					:form-id="labelId"
					size="large"
					@change="(_, __, text) => setName(key, text)"
				/>
				<div class="mt-3">
					<PkpButton is-warnable @click="setValue(null)">
						{{ t('common.delete') }}
					</PkpButton>
				</div>
			</div>
			<div v-else>
				<label :for="searchId" class="text-lg-semibold">
					{{ t('submission.funders.funder.searchPhraseLabel') }}
				</label>
				<FieldAffiliationsRorAutoSuggest
					ref="autoSuggestRef"
					:input-id="searchId"
				/>
			</div>
			<FieldError
				v-if="errors.length"
				:id="`${formId}-${name}-error`"
				:messages="errors"
			/>
		</div>
	</div>
</template>

<script setup>
import {computed, onBeforeUnmount, ref, useId, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldError from '@/components/Form/FieldError.vue';
import FieldAffiliationsRorAutoSuggest from '@/components/Form/fields/FieldAffiliationsRorAutoSuggest.vue';
import FieldText from '@/components/Form/fields/FieldText.vue';
import Icon from '@/components/Icon/Icon.vue';
import {t} from '@/utils/i18n';
import {useRorOrganizations} from './useRorOrganizations.js';

const props = defineProps({
	name: {type: String, required: true},
	formId: {type: String, default: null},
	/** `{ror, name: {en: '…'}}`. The name of an organisation with a ROR id is only shown. */
	value: {type: Object, default: null},
	primaryLocale: {type: String, required: true},
	/** The languages in which the name can be typed, `[{key, label}]` */
	supportedFormLocales: {type: Array, required: true},
	allErrors: {type: Object, default: () => ({})},
});

const emit = defineEmits(['change', 'set-errors']);

const labelId = useId();
const searchId = useId();
const descriptionId = useId();
const errors = computed(() => props.allErrors[props.name] ?? []);

function setValue(value) {
	emit('change', props.name, 'value', value);
}

function setName(locale, text) {
	setValue({...props.value, name: {...props.value.name, [locale]: text}});
}

const {learnRorOrganization} = useRorOrganizations();
const autoSuggestRef = ref(null);

/** What is chosen or typed in the search is the funder. */
watch(
	() => autoSuggestRef.value?.currentSelected[0]?.value,
	async (item) => {
		if (!item) {
			return;
		}
		if (typeof item === 'string') {
			setValue({ror: null, name: {[props.primaryLocale]: item}});
		} else if (await learnRorOrganization(item.ror)) {
			setValue({
				ror: item.ror,
				name: {[props.primaryLocale]: item.name[item.displayLocale]},
			});
		} else {
			autoSuggestRef.value.currentSelected = [];
		}
	},
);

onBeforeUnmount(() => emit('set-errors', props.name, []));
</script>
