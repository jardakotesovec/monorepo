<template>
	<SideModalBody>
		<template #title>{{ t('doi.manager.versions.modalTitle') }}</template>
		<SideModalLayoutBasic>
			<div class="flex flex-col gap-6">
				<section v-for="version in shownVersions" :key="version.id">
					<h3 class="mb-2 text-lg-bold">
						<a
							class="text-primary hover:underline"
							:href="version.url"
							target="_blank"
							rel="noopener"
						>
							{{ version.name }}
							{{
								version.isPublished
									? `(${formatShortDate(version.publicationDate)})`
									: t('publication.status.unpublished')
							}}
						</a>
					</h3>
					<DoiTable
						v-model:typed="editing.typed.value"
						:dois="version.dois"
						:is-editing="editing.isEditing.value"
						:is-disabled="editing.isSaving.value"
						:errors="editing.errors.value"
					/>
				</section>
				<div class="flex items-center justify-end gap-2">
					<DoiEditingButtons :editing="editing" />
				</div>
			</div>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {inject} from 'vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import DoiEditingButtons from './DoiEditingButtons.vue';
import DoiTable from './DoiTable.vue';
import {useDoiEditing} from './useDoiEditing.js';

/** The DOIs of all versions of a submission, in a journal that gives each version its own */
const props = defineProps({
	/** From doiItems.js */
	versions: {type: Array, required: true},
	onSaved: {type: Function, required: true},
});

const {t} = useLocalize();
const {formatShortDate} = useDate();
const closeModal = inject('closeModal');

const shownVersions = props.versions;
const editing = useDoiEditing(
	() => shownVersions.flatMap(({dois}) => dois),
	async () => {
		await props.onSaved();
		if (!editing.isEditing.value) {
			closeModal();
		}
	},
);
</script>
