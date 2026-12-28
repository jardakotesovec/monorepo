<template>
	<SideModalBody>
		<template #title>{{ t('common.insertContent') }}</template>
		<SideModalLayoutBasic>
			<InsertContent
				:items="preparedContent"
				@insert="(text) => emit('insert', text)"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import InsertContent from '@/components/InsertContent/InsertContent.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** See InsertContent */
	preparedContent: {type: Array, required: true},
});
const emit = defineEmits(['insert']);
const {t} = useLocalize();
</script>
