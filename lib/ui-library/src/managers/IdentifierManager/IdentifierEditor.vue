<template>
	<section class="border border-light p-4">
		<h3 class="text-lg-bold text-heading">{{ heading }}</h3>
		<template v-if="identifier.value">
			<p class="mt-2 break-all text-base-normal">
				<a
					v-if="identifier.url"
					class="text-primary underline"
					:href="identifier.url"
				>
					{{ identifier.value }}
				</a>
				<template v-else>{{ identifier.value }}</template>
			</p>
			<PkpButton
				v-if="identifier.can.update"
				class="mt-2"
				is-warnable
				:aria-label="`${t('doi.editor.clearObjectsDoi')}: ${heading}`"
				@click="clear"
			>
				{{ t('doi.editor.clearObjectsDoi') }}
			</PkpButton>
		</template>
		<form
			v-else-if="identifier.isManual && identifier.can.update"
			class="mt-2"
			@submit.prevent="save"
		>
			<FieldText
				name="value"
				:form-id="path"
				:label="identifier.title"
				:description="identifier.requirement ?? ''"
				size="large"
				:value="typed"
				:all-errors="errors"
				@change="(name, prop, value) => (typed = value)"
			/>
			<div class="mt-2 flex gap-2">
				<PkpButton type="submit" :is-disabled="!typed || isSaving">
					{{ t('common.save') }}
				</PkpButton>
				<PkpButton
					v-if="identifier.completion"
					:is-disabled="!typed"
					@click="complete"
				>
					{{ identifier.completion }}
				</PkpButton>
			</div>
		</form>
		<template v-else>
			<p class="mt-2 break-all text-base-normal">
				{{ identifier.suggestion ?? identifier.problem }}
			</p>
			<PkpButton
				v-if="identifier.suggestion && identifier.can.update"
				class="mt-2"
				:aria-label="`${t('common.assign')}: ${heading}`"
				:is-disabled="isAssigning"
				@click="assign"
			>
				{{ t('common.assign') }}
			</PkpButton>
		</template>
	</section>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldText from '@/components/Form/fields/FieldText.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';

/** One public identifier of one item, e.g. its URN: typed in, or made as the settings say */
const props = defineProps({
	/** From the API, `identifiers/{kind}/{id}` */
	identifier: {type: Object, required: true},
	/** The address of the item in the API of identifiers */
	itemPath: {type: String, required: true},
	/** What it is about, e.g. "URN: PDF" */
	heading: {type: String, required: true},
});
const emit = defineEmits(['changed']);

const {t} = useLocalize();
const {notify} = useNotify();
const {confirmRequest} = useConfirmedRequest();
const path = `${props.itemPath}/${props.identifier.name}`;
const typed = ref(props.identifier.suggestion ?? '');
const conflict = ref(null);

function changed() {
	notify(t('common.changesSaved'), 'success');
	emit('changed');
}

const {
	fetch: sendAssign,
	isLoading: isAssigning,
	isSuccess: isAssigned,
} = useFetch(useUrl(`${path}/assign`).apiUrl, {method: 'POST'});
async function assign() {
	await sendAssign();
	if (isAssigned.value) {
		changed();
	}
}

const {
	fetch: sendValue,
	validationError,
	isLoading: isSaving,
	isSuccess: isSaved,
} = useFetch(useUrl(path).apiUrl, {
	method: 'PUT',
	body: computed(() => ({value: typed.value})),
	expectValidationError: true,
	// Something else has it.
	onError: ({status, data}) => {
		if (status === 409) {
			conflict.value = data.detail;
		}
		return status === 409;
	},
});
const errors = computed(
	() =>
		validationError.value?.errors ??
		(conflict.value ? {value: [conflict.value]} : {}),
);
async function save() {
	conflict.value = null;
	await sendValue();
	if (isSaved.value) {
		changed();
	}
}

/** Adds e.g. a check digit. It is not saved yet. */
const {fetch: sendComplete, data: completed} = useFetch(
	useUrl(`identifiers/${props.identifier.name}/complete`).apiUrl,
	{method: 'POST', body: computed(() => ({value: typed.value}))},
);
async function complete() {
	await sendComplete();
	typed.value = completed.value?.data.value ?? typed.value;
}

function clear() {
	confirmRequest({
		title: t('common.delete'),
		message: t('common.confirmDelete'),
		path,
		method: 'PUT',
		body: {value: null},
		onDone: () => {
			typed.value = '';
			changed();
		},
	});
}
</script>
