<template>
	<DialogBody :display-default-footer="false" message="">
		<BuiltForm
			:id="id"
			:build="build"
			@cancel="onClose()"
			@success="onSuccess"
		/>
	</DialogBody>
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import DialogBody from '@/components/Modal/DialogBody.vue';
import {useProgressStore} from '@/stores/progressStore';

/** A short form in a dialog, for `bodyComponent` of openDialog(). A longer one goes in a side panel, see useFormModal(). */
const props = defineProps({
	/** See BuiltForm */
	id: {type: String, required: true},
	/** See BuiltForm */
	build: {type: Function, required: true},
	/** Is called with the answer of the API, when the dialog is closed. */
	onSaved: {type: Function, required: true},
	/** From the dialog */
	onClose: {type: Function, required: true},
});

defineOptions({inheritAttrs: false});

const {block} = useProgressStore();

function onSuccess(saved) {
	props.onClose();
	block(() => props.onSaved(saved));
}
</script>
