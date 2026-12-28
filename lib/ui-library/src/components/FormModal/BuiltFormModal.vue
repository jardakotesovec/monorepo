<template>
	<SideModalBody>
		<template #title>{{ title }}</template>
		<template v-if="description" #description>{{ description }}</template>
		<SideModalLayoutBasic>
			<BuiltForm
				:id="id"
				:build="build"
				:context="context"
				warn-on-close
				@cancel="closeModal()"
				@success="onSuccess"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useProgressStore} from '@/stores/progressStore';

const props = defineProps({
	/** See BuiltForm */
	id: {type: String, required: true},
	title: {type: String, required: true},
	description: {type: String, default: ''},
	/** See BuiltForm */
	build: {type: Function, required: true},
	/** See BuiltForm */
	context: {type: Object, default: () => ({})},
	/** Is called with the answer of the API, when the panel is closed. */
	onSaved: {type: Function, required: true},
});

const closeModal = inject('closeModal');
const {block} = useProgressStore();

function onSuccess(saved) {
	closeModal();
	block(() => props.onSaved(saved));
}
</script>
