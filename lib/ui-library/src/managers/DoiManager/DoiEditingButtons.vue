<template>
	<Spinner v-if="editing.isSaving.value" />
	<template v-if="editing.isEditing.value">
		<PkpButton :is-disabled="editing.isSaving.value" @click="editing.save">
			{{ t('common.save') }}
		</PkpButton>
		<PkpButton
			is-warnable
			:is-disabled="editing.isSaving.value"
			@click="editing.cancel"
		>
			{{ t('common.cancel') }}
		</PkpButton>
	</template>
	<PkpButton
		v-else
		:is-disabled="!editing.canEdit.value"
		@click="editing.start"
	>
		{{ t('common.edit') }}
	</PkpButton>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** From useDoiEditing() */
	editing: {type: Object, required: true},
});

const {t} = useLocalize();
</script>
