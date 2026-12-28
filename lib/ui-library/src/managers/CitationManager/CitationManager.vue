<template>
	<div>
		<div v-if="citationManagerStore.hasLookup" class="mb-4">
			<h3 class="text-xl-bold">
				{{ t('submission.citations.structured.citationsMetadataLookup') }}
			</h3>
			<p class="text-lg-normal">
				{{
					t(
						'submission.citations.structured.citationsMetadataLookup.description',
					)
				}}
			</p>
		</div>
		<BuiltForm
			v-if="publication.can.update"
			id="addCitations"
			:key="addedCount"
			:build="citationManagerStore.buildAddForm"
			@success="onAdded"
		/>
		<CitationLookupProgress
			v-if="citationManagerStore.lookupProgress"
			class="mb-4"
			v-bind="citationManagerStore.lookupProgress"
		/>
		<div class="mb-4 flex flex-wrap items-end justify-between gap-4">
			<Search
				:search-label="t('submission.citations.structured.search.placeholder')"
				:search-phrase="citationManagerStore.searchPhrase"
				@search-phrase-changed="
					(phrase) => (citationManagerStore.searchPhrase = phrase)
				"
			/>
			<div class="flex gap-4">
				<PkpButton
					v-if="citationManagerStore.structuredIds.length"
					is-link
					@click="citationManagerStore.toggleAll()"
				>
					{{
						citationManagerStore.isAllExpanded
							? t('submission.citations.structured.collapseAll')
							: t('submission.citations.structured.expandAll')
					}}
				</PkpButton>
				<PkpButton
					v-if="
						publication.can.update &&
						citationManagerStore.hasLookup &&
						citationManagerStore.citations.length
					"
					is-link
					@click="citationManagerStore.citationReprocessAll()"
				>
					{{ t('submission.citations.structured.reprocessAllCitations') }}
				</PkpButton>
				<PkpButton
					v-if="publication.can.update && citationManagerStore.citations.length"
					is-link
					is-warnable
					@click="citationManagerStore.citationDeleteAll()"
				>
					{{ t('submission.citations.structured.deleteAllLink') }}
				</PkpButton>
			</div>
		</div>
		<ItemTable
			:label="t('submission.citations.structured')"
			:description="t('submission.citations.structured.descriptionTable')"
			:items="citationManagerStore.foundCitations"
			:columns="citationManagerStore.columns"
			:cells="{CitationManagerCellCitation}"
			:get-item-title="({rawCitation}) => rawCitation"
			:get-item-actions="citationManagerStore.getItemActions"
			:ordering="citationManagerStore.ordering"
			:is-loading="citationManagerStore.isLoading"
			:empty-text="
				citationManagerStore.searchPhrase
					? t('grid.noItems')
					: t('submission.citations.structured.emptyCitations')
			"
			@action="(name, citation) => citationManagerStore[name]({citation})"
		/>
	</div>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import ItemTable from '@/components/ItemTable/ItemTable.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import CitationLookupProgress from './CitationLookupProgress.vue';
import CitationManagerCellCitation from './CitationManagerCellCitation.vue';
import {useCitationManagerStore} from './citationManagerStore.js';

const props = defineProps({
	submission: {type: Object, required: true},
	/** The version as the API gives it */
	publication: {type: Object, required: true},
});

const {t} = useLocalize();
const citationManagerStore = useCitationManagerStore(props);

/** After references were added the form starts again, with those that were in the list already. */
const addedCount = ref(0);
function onAdded(_, meta) {
	citationManagerStore.onAdded(meta);
	addedCount.value++;
}
</script>
