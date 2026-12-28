<template>
	<BuiltForm
		:id="id"
		:build="(form) => build(form, issue)"
		:context="{issue}"
		warn-on-close
		@success="saved"
	/>
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';

/** A form in a tab of the panel of an issue */
defineProps({
	issue: {type: Object, required: true},
	/** See BuiltForm */
	id: {type: String, required: true},
	/** `(form, issue) => {}`, see BuiltForm */
	build: {type: Function, required: true},
});
const emit = defineEmits(['changed']);

const {t} = useLocalize();
const {notify} = useNotify();

function saved() {
	notify(t('common.changesSaved'), 'success');
	emit('changed');
}
</script>
