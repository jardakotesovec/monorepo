<template>
	<li class="border-b border-light py-4 first:pt-0">
		<div class="flex items-start justify-between gap-4">
			<div class="text-base-normal">
				<strong v-if="note.author">{{ note.author.name }}</strong>
				<span class="ms-2 text-secondary">
					{{ formatShortDateTime(note.createdAt) }}
				</span>
			</div>
			<PkpButton
				v-if="canDelete"
				is-warnable
				size-variant="compact"
				@click="emit('delete')"
			>
				{{ t('common.delete') }}
			</PkpButton>
		</div>
		<div
			ref="text"
			v-strip-unsafe-html="note.text"
			dir="auto"
			class="semantic-defaults mt-2 text-base-normal"
			:class="{'max-h-48 overflow-hidden': isShortened}"
		/>
		<PkpButton v-if="isShortened" is-link @click="isShortened = false">
			{{ t('common.readMore') }}
		</PkpButton>
	</li>
</template>

<script setup>
import {onMounted, ref, useTemplateRef} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

defineProps({
	/** From the API */
	note: {type: Object, required: true},
	canDelete: {type: Boolean, default: false},
});

const emit = defineEmits(['delete']);

const {t} = useLocalize();
const {formatShortDateTime} = useDate();

/** A long note begins with its first lines. */
const isShortened = ref(true);
const text = useTemplateRef('text');
onMounted(() => {
	isShortened.value = text.value.scrollHeight > text.value.clientHeight;
});
</script>
