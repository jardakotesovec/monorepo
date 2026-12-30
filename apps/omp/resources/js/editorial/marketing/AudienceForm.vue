<template>
	<BuiltForm
		id="audience"
		class="-mx-5 -my-5"
		:build="(form) => buildAudienceForm(form, submission)"
		:context="{submission}"
		@success="onSaved"
	/>
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {buildAudienceForm} from './audienceForm.js';

defineProps({submission: {type: Object, required: true}});

const {t} = useLocalize();
const {notify} = useNotify();
const {triggerDataChange} = useDataChanged();

function onSaved() {
	notify(t('monograph.audience.success'), 'success');
	triggerDataChange();
}
</script>
