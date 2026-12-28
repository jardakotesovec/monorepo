<template>
	<fieldset
		class="pkpFormField"
		:aria-describedby="fieldErrors.length ? errorId : undefined"
	>
		<legend class="pkpFormFieldLabel">
			{{ label }}
			<span class="pkpFormFieldLabel__required">
				<span aria-hidden="true">*</span>
				<span class="-screenReader">{{ t('common.required') }}</span>
			</span>
		</legend>
		<p class="pkpFormField__description">
			{{ t('manager.subscriptions.form.userId.description') }}
		</p>
		<Search
			class="my-2"
			:search-label="t('common.search')"
			:search-phrase="searchPhrase"
			@search-phrase-changed="search"
		/>
		<div
			class="max-h-72 overflow-y-auto border border-light"
			:class="{'sr-only': !message && !people.length}"
			aria-live="polite"
		>
			<p v-if="message" class="p-4 text-base-normal">{{ message }}</p>
			<label
				v-for="person in people"
				:key="person.id"
				class="flex cursor-pointer items-start gap-x-3 border-b border-light px-4 py-3 last:border-b-0 hover:bg-tertiary"
			>
				<input
					type="radio"
					class="mt-1"
					:name="name"
					:value="person.id"
					:checked="person.id === value"
					@change="emit('change', name, 'value', person.id)"
				/>
				<span class="min-w-0 flex-1">
					<span class="block text-base-bold">{{ person.name }}</span>
					<span class="block text-sm-normal text-secondary">
						{{ person.username }}, {{ person.email }}
					</span>
				</span>
			</label>
		</div>
		<FieldError
			v-if="fieldErrors.length"
			:id="errorId"
			:messages="fieldErrors"
		/>
	</fieldset>
</template>

<script setup>
import {computed, ref} from 'vue';
import FieldError from '@/components/Form/FieldError.vue';
import Search from '@/components/Search/Search.vue';
import {useFieldStatus} from '@/components/Form/useFieldStatus';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';

/** Chooses who has a subscription, of all users of the journal */
const props = defineProps({
	name: {type: String, required: true},
	label: {type: String, required: true},
	/** The id of the user */
	value: {type: Number, default: null},
	isRequired: {type: Boolean, default: true},
	allErrors: {type: Object, default: () => ({})},
	/** Who has it now: `{id, name, username, email}` */
	subscriber: {type: Object, default: null},
});

const emit = defineEmits(['change']);

/** The API does not search for less. */
const MIN_LENGTH = 2;

const {t} = useLocalize();
const {fieldErrors, errorId} = useFieldStatus(props);

const searchPhrase = ref('');
const people = ref([props.subscriber].filter(Boolean));

const {
	data,
	isLoading,
	fetch: fetchPeople,
} = useFetch(useUrl('possibleSubscribers').apiUrl, {
	query: computed(() => ({search: searchPhrase.value})),
});

const message = computed(() => {
	if (isLoading.value) {
		return t('common.loading');
	}
	if (!searchPhrase.value || people.value.length) {
		return '';
	}
	return searchPhrase.value.length < MIN_LENGTH
		? t('manager.subscriptions.form.userId.tooShort')
		: t('common.noItemsFound');
});

async function search(phrase) {
	searchPhrase.value = phrase.trim();
	people.value = [];
	emit('change', props.name, 'value', null);

	if (!searchPhrase.value) {
		return choose(props.subscriber);
	}
	if (searchPhrase.value.length < MIN_LENGTH) {
		return;
	}

	const asked = searchPhrase.value;
	await fetchPeople();
	// An answer to what was asked before comes too late.
	if (asked === searchPhrase.value) {
		people.value = data.value?.data ?? [];
	}
}

/** Back to the one who has it */
function choose(person) {
	if (person) {
		people.value = [person];
		emit('change', props.name, 'value', person.id);
	}
}
</script>
