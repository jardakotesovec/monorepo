<template>
	<p v-if="description" class="mb-8 text-base-normal">{{ description }}</p>
	<BuiltForm
		:id="`profile_${id}`"
		:key="round"
		:build="build"
		@changed="(isChanged) => store.setChanged(id, isChanged)"
		@success="onSuccess"
	/>
</template>

<script setup>
import {ref} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useProfilePageStore} from './profilePageStore.js';

const props = defineProps({
	id: {type: String, required: true},
	/** See BuiltForm */
	build: {type: Function, required: true},
	/** Above the form */
	description: {type: String, default: ''},
	/** Whether the form is empty again after it was sent, as that for the password */
	startsAgain: {type: Boolean, default: false},
});

const emit = defineEmits(['success']);

const {t} = useLocalize();
const {notify} = useNotify();
const store = useProfilePageStore();
const round = ref(0);

async function onSuccess(saved) {
	await store.onSaved();
	emit('success', saved);
	if (props.startsAgain) {
		store.setChanged(props.id, false);
		round.value++;
		// The new form does not know that the old one was saved.
		notify(t('common.changesSaved'), 'success');
	}
}
</script>
