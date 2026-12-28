<template>
	<section :aria-label="t('submission.informationCenter.notes')">
		<p v-if="data && !notes.length" class="mb-4 text-base-normal">
			{{ t('informationCenter.noNotes') }}
		</p>
		<ul>
			<NoteManagerItem
				v-for="note in notes"
				:key="note.id"
				:note="note"
				:can-delete="note.can.delete"
				@delete="confirmDelete(note)"
			/>
		</ul>
		<BuiltForm
			id="note"
			:key="formKey"
			:build="buildForm"
			warn-on-close
			@success="onAdded"
		/>
		<template v-if="sourceNotes.length">
			<h3 class="mt-6 text-lg-bold text-heading">
				{{ t('informationCenter.pastNotes') }}
			</h3>
			<ul class="mt-2">
				<NoteManagerItem
					v-for="note in sourceNotes"
					:key="note.id"
					:note="note"
				/>
			</ul>
		</template>
	</section>
</template>

<script setup>
import {computed, ref} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import NoteManagerItem from './NoteManagerItem.vue';

/** What the editorial team noted about a submission or a file */
const props = defineProps({
	/** Of the notes in the API */
	path: {type: String, required: true},
});

const emit = defineEmits(['posted']);

const {t} = useLocalize();
const {notify} = useNotify();
const {confirmRequest} = useConfirmedRequest();

const {apiUrl} = useUrl(props.path);
const {data, fetch} = useFetch(apiUrl);
fetch();

const notes = computed(() => data.value?.data ?? []);
/** Those on the file of which this one is a copy */
const sourceNotes = computed(() => data.value?.meta?.sourceNotes ?? []);

function buildForm({initEmptyForm, addPage, addGroup, addFieldRichTextArea}) {
	initEmptyForm('note', {action: apiUrl.value, method: 'POST'});
	addPage('default', {
		submitButton: {label: t('informationCenter.addNote')},
	});
	addGroup('default');
	addFieldRichTextArea('text', {
		label: t('common.note'),
		isRequired: true,
		value: '',
	});
}

const formKey = ref(1);
function onAdded() {
	notify(t('notification.addedNote'), 'success');
	formKey.value++;
	fetch();
	emit('posted');
}

function confirmDelete({id}) {
	confirmRequest({
		title: t('common.confirm'),
		message: t('informationCenter.deleteConfirm'),
		path: `${props.path}/${id}`,
		confirmLabel: t('common.ok'),
		onDone: () => {
			notify(t('notification.removedNote'), 'success');
			return fetch();
		},
	});
}
</script>
