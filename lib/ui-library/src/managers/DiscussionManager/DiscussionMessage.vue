<template>
	<li>
		<div
			class="flex items-center justify-between gap-x-4 border border-light bg-tertiary p-3"
		>
			<h3 class="text-lg-bold">
				{{
					t('discussion.messageFrom', {
						from:
							message.author?.username ?? t('mailable.system').toLowerCase(),
					})
				}}
			</h3>
			<span class="flex items-center gap-x-4 text-lg-normal">
				{{ formatShortDateTime(message.createdAt) }}
				<PkpButton
					v-if="message.can.delete"
					is-link
					is-warnable
					@click="emit('delete')"
				>
					{{ t('common.delete') }}
				</PkpButton>
			</span>
		</div>
		<div class="break-words border border-t-0 border-light p-4">
			<div
				v-strip-unsafe-html="message.text"
				dir="auto"
				class="semantic-defaults"
			/>
		</div>
		<ul v-if="message.files.length" :aria-label="t('common.attachedFiles')">
			<li
				v-for="file in message.files"
				:key="file.id"
				class="border-x border-b border-light px-1 py-2"
			>
				<File
					:mime-type="file.mimeType"
					:name="localize(file.name)"
					:url="file.url"
				/>
			</li>
		</ul>
	</li>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import File from '@/components/File/File.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** From the API */
	message: {type: Object, required: true},
});

const emit = defineEmits(['delete']);

const {t, localize} = useLocalize();
const {formatShortDateTime} = useDate();
</script>
