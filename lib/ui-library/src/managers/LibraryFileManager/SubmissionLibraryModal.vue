<template>
	<SideModalBody>
		<template #title>{{ t('grid.libraryFiles.submission.title') }}</template>
		<template #actions>
			<PkpButton @click="openSideModal(JournalLibraryModal, {})">
				{{ t('grid.action.viewLibrary') }}
			</PkpButton>
		</template>
		<SideModalLayoutBasic>
			<LibraryFileManager :submission-id="submissionId" />
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import JournalLibraryModal from './JournalLibraryModal.vue';
import LibraryFileManager from './LibraryFileManager.vue';

defineProps({
	submissionId: {type: Number, required: true},
});

const {t} = useLocalize();
const {openSideModal} = useModal();
</script>
