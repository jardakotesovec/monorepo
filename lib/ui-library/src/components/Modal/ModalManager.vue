<template>
	<SideModal
		v-if="modal"
		:key="modal.id"
		:data-cy="
			modal.isOpen && level === dialogLevel ? 'active-modal' : undefined
		"
		:open="modal.isOpen"
		:modal-level="level"
		@close="modalStore.closeSideModalById(modal.id)"
	>
		<component :is="modal.component" v-bind="modal.props" />
		<ModalManager :level="level + 1" />
	</SideModal>
	<PkpDialog
		v-if="dialog && level === dialogLevel + 1"
		:key="dialog.id"
		opened
		v-bind="dialog.props"
		:dialog-id="dialog.id"
		@close="modalStore.closeDialog"
	/>
</template>

<script setup>
import {computed} from 'vue';
import {storeToRefs} from 'pinia';
import {useModalStore} from '@/stores/modalStore';
import SideModal from '@/components/Modal/SideModal.vue';
import PkpDialog from '@/components/Modal/Dialog.vue';

/**
 * Shows what useModal() opens. The next side modal, and the dialog that is over the last
 * one, are inside of the one below: only so each of them keeps the focus.
 */
const props = defineProps({
	/** Only the manager itself sets it, for the modals inside. */
	level: {type: Number, default: 1},
});

const modalStore = useModalStore();
const {sideModals, dialog, dialogLevel} = storeToRefs(modalStore);
const modal = computed(() => sideModals.value[props.level - 1]);
</script>
