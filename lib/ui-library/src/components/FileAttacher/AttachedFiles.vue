<template>
	<ul v-if="attachments.length" :aria-label="t('common.attachedFiles')">
		<li
			v-for="attachment in attachments"
			:key="attachment.key"
			class="flex items-center justify-between border-t border-light px-1 py-2"
		>
			<File
				:name="attachment.name"
				:mime-type="attachment.mimeType"
				:url="attachment.url ?? undefined"
				class="px-2"
			/>
			<PkpButton
				is-link
				is-warnable
				:aria-label="t('common.removeItem', {item: attachment.name})"
				@click="emit('remove', attachment)"
			>
				{{ t('common.remove') }}
			</PkpButton>
		</li>
	</ul>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import File from '@/components/File/File.vue';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** See toAttachment() */
	attachments: {type: Array, required: true},
});

const emit = defineEmits(['remove']);

const {t} = useLocalize();
</script>
