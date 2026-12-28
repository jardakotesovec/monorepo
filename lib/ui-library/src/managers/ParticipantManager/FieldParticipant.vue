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
		<Search
			class="my-2"
			:search-label="t('common.search')"
			:search-phrase="searchPhrase"
			@search-phrase-changed="search"
		/>
		<div
			class="max-h-96 overflow-y-auto border border-light"
			aria-live="polite"
		>
			<p v-if="!candidates.length" class="p-4 text-base-normal">
				{{ isLoading ? t('common.loading') : t('common.noItemsFound') }}
			</p>
			<label
				v-for="candidate in candidates"
				:key="candidate.id"
				class="flex cursor-pointer items-start gap-x-3 border-b border-light px-4 py-3 last:border-b-0 hover:bg-tertiary"
			>
				<input
					type="radio"
					class="mt-1"
					:name="name"
					:value="candidate.id"
					:checked="candidate.id === value"
					@change="choose(candidate)"
				/>
				<span class="min-w-0 flex-1">
					<span class="block text-base-bold">{{ candidate.name }}</span>
					<span
						v-if="localize(candidate.affiliation)"
						class="block text-sm-normal text-secondary"
					>
						{{ localize(candidate.affiliation) }}
					</span>
					<span
						v-if="candidate.interests.length"
						class="block text-sm-normal text-secondary"
					>
						{{ t('user.interests') }}:
						{{ candidate.interests.join(t('common.commaListSeparator')) }}
					</span>
				</span>
				<span class="text-sm-normal text-secondary">
					{{
						t('participantManager.activeAssignments', {
							count: candidate.activeAssignments,
						})
					}}
				</span>
			</label>
		</div>
		<PkpButton
			v-if="candidates.length < total"
			class="mt-2"
			:is-disabled="isLoading"
			@click="load(page + 1)"
		>
			{{ t('grid.action.moreItems') }}
		</PkpButton>
		<FieldError
			v-if="fieldErrors.length"
			:id="errorId"
			:messages="fieldErrors"
		/>
	</fieldset>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldError from '@/components/Form/FieldError.vue';
import Search from '@/components/Search/Search.vue';
import {useFieldStatus} from '@/components/Form/useFieldStatus';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';

/** Chooses who will work on a submission, of those who have the role. */
const props = defineProps({
	name: {type: String, required: true},
	label: {type: String, required: true},
	/** The id of the user */
	value: {type: Number, default: null},
	isRequired: {type: Boolean, default: true},
	allErrors: {type: Object, default: () => ({})},
	submissionId: {type: Number, required: true},
	userGroupId: {type: Number, required: true},
});

const emit = defineEmits(['change']);

const {t, localize} = useLocalize();
const {openDialog} = useModal();
const {fieldErrors, errorId} = useFieldStatus(props);

const searchPhrase = ref('');
const page = ref(1);
const candidates = ref([]);

const {
	data,
	isLoading,
	fetch: fetchPage,
} = useFetch(
	useUrl(`submissions/${props.submissionId}/participantCandidates`).apiUrl,
	{
		query: computed(() => ({
			userGroupId: props.userGroupId,
			page: page.value,
			perPage: 20,
			...(searchPhrase.value && {search: searchPhrase.value}),
		})),
	},
);
const total = computed(() => data.value?.meta.total ?? 0);

async function load(number) {
	page.value = number;
	const asked = [props.userGroupId, searchPhrase.value];
	await fetchPage();
	// An answer to what was asked before comes too late.
	if (asked[0] !== props.userGroupId || asked[1] !== searchPhrase.value) {
		return;
	}
	const found = data.value?.data ?? [];
	candidates.value = number === 1 ? found : [...candidates.value, ...found];
}

function change(id) {
	emit('change', props.name, 'value', id);
}

function search(phrase) {
	searchPhrase.value = phrase;
	change(null);
	load(1);
}

function choose(candidate) {
	change(candidate.id);

	if (candidate.reviewsAnonymously) {
		openDialog({
			title: t('common.warning'),
			message: t('editor.submission.addStageParticipant.form.reviewerWarning'),
			modalStyle: 'negative',
			actions: [
				{
					label: t('common.ok'),
					isPrimary: true,
					callback: (close) => close(),
				},
			],
		});
	}
}

watch(
	() => props.userGroupId,
	() => {
		candidates.value = [];
		change(null);
		load(1);
	},
);
load(1);
</script>
