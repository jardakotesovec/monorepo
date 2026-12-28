<template>
	<BuiltForm
		v-if="settings"
		:id="`pluginSettings_${plugin.name}`"
		:key="round"
		:build="(form) => buildPluginSettingsForm(form, {plugin, ...settings})"
		class="border border-light"
		@success="onSaved"
	/>
</template>

<script setup>
import {computed, ref} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {buildPluginSettingsForm} from './pluginSettingsForm.js';

/** The settings of a plugin as a part of a page. Nothing if it has none. Use it with a key if the plugin can change. */
const props = defineProps({
	/** Only its `name` is needed */
	plugin: {type: Object, required: true},
});
const emit = defineEmits(['saved']);

const {t} = useLocalize();
const {notify} = useNotify();

const {data, fetch} = useFetch(
	useUrl(`plugins/${props.plugin.name}/settings`).apiUrl,
	{onError: ({status}) => status === 403},
);
const settings = computed(() => data.value?.data);
fetch();

const round = ref(0);
/** The answer has the fields as well as the values, so the form cannot take it over. */
async function onSaved() {
	await fetch();
	round.value++;
	// The new form does not know that it was saved.
	notify(t('form.saved'), 'success');
	emit('saved');
}
</script>
