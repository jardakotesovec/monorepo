<template>
	<!-- To be able to scroll to this field on error-->
	<div
		:id="`${props.formId}-${props.name}`"
		class="pkpFormField pkpFormField--affiliations"
	>
		<div class="pkpFormField__heading">
			<FormFieldLabel
				:id="labelId"
				:label="t('user.affiliations', {})"
				:is-required="isRequiredNow"
			/>
		</div>
		<div :id="descriptionId" class="pkpFormField__description">
			{{ t('user.affiliations.description', {}) }}
		</div>
		<div class="pkpFormField__control pkpFormField--affiliations__control">
			<PkpTable :labelled-by="labelId" :described-by="describedByIds">
				<TableHeader>
					<TableColumn id="" class="w-[45%]">
						{{ t('user.affiliations.institution', {}) }}
					</TableColumn>
					<TableColumn id="">
						{{ t('user.affiliations.translation', {}) }}
					</TableColumn>
					<TableColumn id="" class="w-[100px]">&nbsp;</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow
						v-for="(affiliation, affiliationIndex) in currentValue"
						:key="affiliationIndex"
					>
						<TableCell>
							<div
								v-if="affiliation.name[primaryLocale]"
								class="flex items-center"
							>
								<span class="inline-block align-middle text-lg-semibold">
									{{ affiliation.name[primaryLocale] }}
								</span>
								<a
									v-if="affiliation.ror"
									:href="affiliation.ror"
									class="inline-block align-middle"
									target="_blank"
								>
									<span class="sr-only">{{ affiliation.ror }}</span>
									<Icon
										icon="ROR"
										:class="'ms-2 inline-block h-auto w-6 align-middle'"
										:inline="true"
									/>
								</a>
							</div>
							<div v-else>
								<span class="text-lg-semibold text-negative">
									{{
										t('user.affiliations.primaryLocaleRequired', {
											primaryLocale: getLocaleDisplayName(primaryLocale),
										})
									}}
								</span>
							</div>
						</TableCell>
						<TableCell>
							<div v-if="affiliation.ror">
								<a
									:href="affiliation.ror"
									class="flex cursor-pointer py-2 align-middle text-lg-semibold"
									target="_blank"
								>
									{{ affiliation.ror }}
								</a>
							</div>
							<div v-else>
								<button
									type="button"
									class="flex cursor-pointer items-center border-transparent py-2 text-lg-semibold text-primary hover:underline"
									:aria-expanded="affiliationIndex === indexEditMode"
									@click="toggleEditMode(affiliationIndex)"
								>
									<Icon
										:icon="
											translations(affiliation).count ===
											translations(affiliation).total
												? 'Complete'
												: 'InProgress'
										"
										:class="'inline-block h-auto w-6 align-middle'"
										:inline="true"
									/>
									{{ translations(affiliation).label }}
								</button>
								<div
									v-if="
										affiliationIndex === indexEditMode ||
										errors?.[affiliationIndex]?.name
									"
								>
									<div
										v-for="affiliationNameLocale in supportedLocales"
										:key="affiliationNameLocale"
									>
										<div>
											<FieldText
												:label="getTextFieldLabel(affiliationNameLocale)"
												:value="affiliation.name[affiliationNameLocale]"
												name="name"
												:form-id="`${labelId}-${affiliationIndex}-${affiliationNameLocale}`"
												:all-errors="{
													name: errors?.[affiliationIndex]?.name?.[
														affiliationNameLocale
													],
												}"
												size="large"
												:is-required="affiliationNameLocale === primaryLocale"
												@change="
													(fieldName, _, fieldValue) => {
														updateAffiliationName(
															affiliationIndex,
															affiliationNameLocale,
															fieldValue,
														);
													}
												"
											/>
										</div>
									</div>
								</div>
							</div>
						</TableCell>
						<TableCell>
							<DropdownActions
								v-if="!(affiliationIndex === indexEditMode)"
								v-bind="rowActionsArgs(affiliationIndex)"
								:class="'dropDownActions border-transparent py-1.5'"
								@action="
									(actionName) =>
										rowActionsHandler(actionName, affiliationIndex)
								"
							/>
						</TableCell>
					</TableRow>
					<TableRow>
						<TableCell class="align-top">
							<label :for="searchId" class="text-lg-semibold">
								{{
									t('user.affiliations.searchPhraseLabel', {
										language: getLocaleDisplayName(primaryLocale),
									})
								}}
							</label>
							<FieldAffiliationsRorAutoSuggest
								ref="autoSuggestRef"
								:input-id="searchId"
								:filter-ids="currentValueRorIds"
							/>
						</TableCell>
						<TableCell class="align-bottom">
							<div v-if="showNewAffiliationForm">
								<div v-if="newAffiliation.ror">
									<a
										:href="newAffiliation.ror"
										class="flex cursor-pointer items-center py-[0.625rem] text-lg-semibold"
										target="_blank"
									>
										{{ newAffiliation.ror }}
										<Icon
											icon="ROR"
											:class="'ms-2 inline-block h-auto w-6 align-middle'"
											:inline="true"
										/>
									</a>
								</div>
								<div v-else>
									<div>
										<span
											class="flex items-center py-[0.5rem] text-lg-semibold"
										>
											<Icon
												:icon="
													translations(newAffiliation).count ===
													translations(newAffiliation).total
														? 'Complete'
														: 'InProgress'
												"
												:class="'inline-block h-auto w-6 align-middle'"
												:inline="true"
											/>
											<span class="align-middle">
												{{ translations(newAffiliation).label }}
											</span>
										</span>
									</div>
									<div
										v-for="newAffiliationNameLocale in supportedLocales"
										:key="newAffiliationNameLocale"
									>
										<div v-if="newAffiliationNameLocale !== primaryLocale">
											<div>
												<FieldText
													:label="getTextFieldLabel(newAffiliationNameLocale)"
													:value="newAffiliation.name[newAffiliationNameLocale]"
													name="name"
													:form-id="`${labelId}-new-${newAffiliationNameLocale}`"
													size="large"
													@change="
														(fieldName, _, fieldValue) => {
															updateNewAffiliationName(
																newAffiliationNameLocale,
																fieldValue,
															);
														}
													"
												/>
											</div>
										</div>
									</div>
								</div>
							</div>
						</TableCell>
						<TableCell class="text-end">
							<div v-if="showNewAffiliationForm">
								<Button
									:disabled="!newAffiliation.name[primaryLocale] || isAdding"
									@click="handleInsertToAffiliationsList"
								>
									{{ t('common.add', {}) }}
								</Button>
							</div>
						</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<FieldError
				v-if="fieldErrors.length"
				:id="errorId"
				:messages="fieldErrors"
			/>
		</div>
	</div>
</template>

<script setup>
import {ref, computed, watch, onBeforeUnmount, useId} from 'vue';
import {t} from '@/utils/i18n';
import {useModal} from '@/composables/useModal';
import Button from '@/components/Button/Button.vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import FormFieldLabel from '@/components/Form/FormFieldLabel.vue';
import FieldError from '@/components/Form/FieldError.vue';
import {useFieldStatus} from '@/components/Form/useFieldStatus';
import FieldText from '@/components/Form/fields/FieldText.vue';
import FieldAffiliationsRorAutoSuggest from '@/components/Form/fields/FieldAffiliationsRorAutoSuggest.vue';
import Icon from '@/components/Icon/Icon.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableRow from '@/components/Table/TableRow.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableCell from '@/components/Table/TableCell.vue';
import {escapeHtml} from '@/utils/html';
import {useRorOrganizations} from '@/components/Form/fields/useRorOrganizations.js';

const props = defineProps({
	/** Field key used for form submission */
	name: {
		type: String,
		default: null,
	},
	/** The ID of the form this field should appear in. This is passed down from the `Form`.  */
	formId: {
		type: String,
		default: null,
	},
	/** Current value of the field: `[{ror, name: {en: '…'}}]`. The name of an organisation with a ROR id is only shown. */
	value: {
		type: Array,
		default: () => [],
	},
	/** Set by this field, see `validate()` of the form */
	unfinished: {type: String, default: null},
	/** Default locale of the form */
	primaryLocale: {
		type: String,
		default: 'en',
	},
	/** List of supported locales */
	locales: {
		type: Array,
		default: () => [],
	},
	/** Whether a value is required. A condition such as `['contributorType', ['PERSON']]` requires it only when another field has one of the values. */
	isRequired: {
		type: [Boolean, Array],
		default: false,
	},
	/** Object containing all form errors */
	allErrors: {
		type: Object,
		default() {
			return {};
		},
	},
});

/**
 * Accessibility
 */
const labelId = useId();
const searchId = useId();
const descriptionId = useId();
const {isRequiredNow, fieldErrors, errorId} = useFieldStatus(props);
const describedByIds = computed(() =>
	fieldErrors.value.length ? `${descriptionId} ${errorId}` : descriptionId,
);

const primaryLocale = props.primaryLocale;
const locales = props.locales;
const currentValue = computed({
	get: () => props.value,
	set: (newVal) => emit('change', props.name, 'value', newVal),
});
const currentValueRorIds = computed(() => {
	return currentValue.value
		.filter((item) => item['ror'])
		.map((item) => {
			return item['ror'];
		});
});
// A form without texts in several languages has no list of them.
const supportedLocales = props.locales.length
	? props.locales.map((language) => language.key)
	: [primaryLocale];
const autoSuggestRef = ref(null);
const autoSuggestSelected = computed({
	get: () => autoSuggestRef.value?.currentSelected,
	set: (newVal) => (autoSuggestRef.value.currentSelected = newVal),
});
const indexEditMode = ref(-1);
/** What was found or typed, until it is added to the list */
const newAffiliation = ref(null);
const isAdding = ref(false);
const emit = defineEmits(['change', 'set-errors']);

/** What was typed or chosen and is not in the list yet */
const notAdded = computed(
	() =>
		newAffiliation.value?.name[primaryLocale] ||
		autoSuggestRef.value?.inputValue,
);
watch(notAdded, (affiliation) =>
	emit(
		'change',
		props.name,
		'unfinished',
		affiliation ? t('user.affiliations.notAdded', {affiliation}) : null,
	),
);

const errors = computed(() => {
	if (!Object.keys(props.allErrors).includes(props.name)) {
		return [];
	}
	return props.allErrors[props.name];
});

// new affiliation form

const showNewAffiliationForm = computed(() => !!newAffiliation.value);

watch(autoSuggestSelected, (selected) => {
	const [item] = selected;
	newAffiliation.value = item ? toAffiliation(item.value) : null;
});

function toAffiliation(item) {
	const isKnown = typeof item === 'object';
	return {
		ror: isKnown ? item.ror : null,
		name: {
			...Object.fromEntries(supportedLocales.map((locale) => [locale, ''])),
			[primaryLocale]: isKnown ? item.name[item.displayLocale] : item,
		},
	};
}

const {learnRorOrganization} = useRorOrganizations();

async function handleInsertToAffiliationsList() {
	const {ror, name} = newAffiliation.value;
	isAdding.value = true;
	const isKnown = !ror || (await learnRorOrganization(ror));
	isAdding.value = false;
	if (!isKnown) {
		return;
	}

	// The value is replaced, not changed in place, so that the form is told about the change
	currentValue.value = [...currentValue.value, {ror, name: {...name}}];
	newAffiliation.value = null;
	autoSuggestSelected.value = [];
}

function updateNewAffiliationName(locale, value) {
	newAffiliation.value = (() => {
		return {
			...newAffiliation.value,
			name: {
				...newAffiliation.value.name,
				[locale]: value,
			},
		};
	})();
}

// row methods

const rowActionsArgs = function (index) {
	let actions = [];
	if (!currentValue.value[index].ror) {
		actions.push({
			label: t('user.affiliations.translationEditActionLabel', {}),
			name: 'edit',
			id: index,
		});
	}
	actions.push({
		label: t('user.affiliations.translationDeleteActionLabel', {}),
		name: 'delete',
		isWarnable: true,
		id: index,
	});
	return {
		actions: actions,
		label: t('user.affiliations.translationActionsAriaLabel', {}),
		ariaLabel: t('user.affiliations.translationActionsAriaLabel', {}),
		direction: 'left',
		buttonVariant: 'ellipsis',
	};
};

function rowActionsHandler(actionName, affiliationIndex) {
	switch (actionName) {
		case 'edit':
			toggleEditMode(affiliationIndex);
			break;
		case 'delete':
			deleteRow(affiliationIndex);
			break;
		default:
			console.error(`No handler for action: ${actionName}`);
	}
}

function toggleEditMode(index) {
	if (indexEditMode.value === index) {
		indexEditMode.value = -1;
	} else {
		indexEditMode.value = index;
	}
}

function deleteRow(index) {
	const {openDialog} = useModal();
	openDialog({
		title: t('user.affiliations.deleteModal.title', {}),
		message: t('user.affiliations.deleteModal.message', {
			affiliation: escapeHtml(currentValue.value[index].name[primaryLocale]),
		}),
		actions: [
			{
				label: t('common.yes', {}),
				isWarnable: true,
				callback: async (close) => {
					currentValue.value = currentValue.value.filter((_, i) => i !== index);
					close();
				},
			},
			{
				label: t('common.no', {}),
				isPrimary: true,
				callback: (close) => {
					close();
				},
			},
		],
		close: () => {},
	});
}

function updateAffiliationName(affiliationIndex, locale, value) {
	currentValue.value = currentValue.value.map((affiliation, index) => {
		if (index !== affiliationIndex) {
			return affiliation;
		}
		return {
			...affiliation,
			name: {
				...affiliation.name,
				[locale]: value,
			},
		};
	});
}

// helper methods

function getLocaleDisplayName(locale) {
	let displayName = locale;
	locales.forEach((language) => {
		if (language.key === locale) {
			displayName = language.label;
		}
	});
	return displayName;
}

function translations(affiliation) {
	let result = {
		label: '',
		count: 0,
		total: supportedLocales.length,
	};
	result.count = supportedLocales.filter(
		(locale) => affiliation.name[locale],
	).length;
	if (result.total === result.count) {
		result.label = t('user.affiliations.translationsAllAvailable', {});
	} else {
		result.label = t('user.affiliations.translationsSomeAvailable', {
			count: result.count,
			total: result.total,
		});
	}
	return result;
}

function getTextFieldLabel(locale) {
	return t('user.affiliations.typeTranslationNameInLanguageLabel', {
		language: getLocaleDisplayName(locale),
	});
}

onBeforeUnmount(() => {
	emit('change', props.name, 'unfinished', null);
	emit('set-errors', props.name, []);
});
</script>
