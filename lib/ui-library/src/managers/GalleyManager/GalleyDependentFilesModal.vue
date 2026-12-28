<template>
	<SideModalBody>
		<template #title>{{ t('submission.manageDependentFiles') }}</template>
		<template #description>{{ localize(file.name) }}</template>
		<SideModalLayoutBasic>
			<DependentFileManager :submission="submission" :file="file" />
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import DependentFileManager from '@/managers/FileManager/DependentFileManager.vue';

defineProps({
	submission: {type: Object, required: true},
	/** A file that shows others, such as a web page with images */
	file: {type: Object, required: true},
});

const {t, localize} = useLocalize();
</script>
