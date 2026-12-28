<template>
	<SideModalBody>
		<template #title>{{ t('manager.publication.library') }}</template>
		<SideModalLayoutBasic>
			<LibraryFileManager />
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import LibraryFileManager from './LibraryFileManager.vue';

const {t} = useLocalize();
</script>
