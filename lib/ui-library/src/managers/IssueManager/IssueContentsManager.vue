<template>
	<PkpTable :show-spinner="store.isLoading">
		<template #label>
			<h3>{{ t('issue.toc') }}</h3>
		</template>
		<template #top-controls>
			<div class="flex flex-wrap items-center justify-end gap-2">
				<template v-if="store.isOrdering">
					<PkpButton
						:is-disabled="store.isSavingOrder"
						@click="store.saveOrder"
					>
						{{ t('grid.action.saveOrdering') }}
					</PkpButton>
					<PkpButton
						is-warnable
						:is-disabled="store.isSavingOrder"
						@click="store.cancelOrdering"
					>
						{{ t('grid.action.cancelOrdering') }}
					</PkpButton>
				</template>
				<template v-else>
					<PkpButton
						v-if="store.can.update && store.hasCustomSectionOrder"
						@click="store.resetSections"
					>
						{{ t('editor.issues.useJournalSectionOrder') }}
					</PkpButton>
					<PkpButton v-if="store.canOrder" @click="store.startOrdering">
						{{ t('grid.action.order') }}
					</PkpButton>
				</template>
			</div>
		</template>
		<TableHeader>
			<TableColumn v-for="(column, i) in store.columns" :key="i">
				{{ column.header }}
			</TableColumn>
			<TableColumn>
				<span class="sr-only">
					{{
						store.isOrdering ? t('grid.action.order') : t('common.moreActions')
					}}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody
			:empty-text="
				store.isLoading ? t('common.loading') : t('editor.issues.noArticles')
			"
		>
			<template v-for="section in store.sections" :key="section.sectionId">
				<TableRow :striped="false">
					<TableCell is-row-header :colspan="store.columns.length">
						<span class="text-lg-medium text-secondary">
							{{ localize(section.title) }}
						</span>
					</TableCell>
					<TableCellOrder
						v-if="store.isOrdering"
						:item-title="localize(section.title)"
						@up="store.moveSection(section.sectionId, -1)"
						@down="store.moveSection(section.sectionId, 1)"
					/>
					<TableCell v-else />
				</TableRow>
				<TableRow
					v-for="article in section.articles"
					:key="article.submissionId"
					:striped="false"
				>
					<component
						:is="cells[column.component] ?? column.component"
						v-for="(column, i) in store.columns"
						:key="i"
						:item="article"
						:is-row-header="i === 0"
						v-bind="column.props"
						@action="(name) => store[name](article)"
					/>
					<TableCellOrder
						v-if="store.isOrdering"
						:item-title="stripHtml(article.title)"
						@up="store.moveArticle(article.submissionId, -1)"
						@down="store.moveArticle(article.submissionId, 1)"
					/>
					<TableCell v-else>
						<div class="flex justify-end">
							<DropdownActions
								:label="`${t('common.moreActions')}: ${stripHtml(article.title)}`"
								button-variant="ellipsis"
								:actions="store.getItemActions(article)"
								@action="(name) => store[name](article)"
							/>
						</div>
					</TableCell>
				</TableRow>
			</template>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import DropdownActions from '@/components/DropdownActions/DropdownActions.vue';
import ItemTableCellSwitch from '@/components/ItemTable/ItemTableCellSwitch.vue';
import ItemTableCellText from '@/components/ItemTable/ItemTableCellText.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableCellOrder from '@/components/Table/TableCellOrder.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import {stripHtml} from '@/utils/html';
import IssueContentsManagerCellTitle from './IssueContentsManagerCellTitle.vue';
import {useIssueContentsManagerStore} from './issueContentsManagerStore.js';

const props = defineProps({issue: {type: Object, required: true}});
const emit = defineEmits(['changed']);

const {t, localize} = useLocalize();
const store = useIssueContentsManagerStore({
	issue: props.issue,
	onChanged: () => emit('changed'),
});
const cells = {
	undefined: ItemTableCellText,
	IssueContentsManagerCellTitle,
	ItemTableCellSwitch,
};
</script>
