<template>
	<div v-if="letters.length" class="border border-light">
		<h3 class="m-3 text-lg-bold text-heading">
			{{ t('notification.notifications') }}
		</h3>
		<ul>
			<li
				v-for="letter in letters"
				:key="letter.id"
				class="flex items-center border-t border-light px-3 py-1"
			>
				<button
					type="button"
					class="flex-1 text-start text-base-normal text-primary hover:underline"
					@click="openSideModal(WorkflowLetterModal, {letter})"
				>
					{{ letter.subject }}
				</button>
				<span class="ms-4 shrink-0 text-base-normal text-secondary">
					{{ formatShortDateTime(letter.sentAt) }}
				</span>
			</li>
		</ul>
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import WorkflowLetterModal from '../modals/WorkflowLetterModal.vue';

/** What the editors wrote to the author. */
const props = defineProps({submission: {type: Object, required: true}});

const {t} = useLocalize();
const {formatShortDateTime} = useDate();
const {openSideModal} = useModal();

const {data, fetch} = useFetch(
	useUrl(`submissions/${props.submission.id}/letters`).apiUrl,
);
const letters = computed(() => data.value?.data ?? []);

fetch();
useDataChanged(() => fetch());
</script>
