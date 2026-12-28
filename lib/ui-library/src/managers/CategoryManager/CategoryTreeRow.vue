<template>
	<TableRow>
		<component
			:is="Components[column.component] || column.component"
			v-for="(column, i) in categoryManagerStore.columns"
			:key="i"
			:category="category"
			:depth="depth"
			v-bind="column.props"
		></component>
		<TableCellTreeExpand
			:is-expanded="categoryManagerStore.isExpanded(category.id)"
			:is-displayed="category.subcategories.length > 0"
			:depth="depth"
			:expand-label="t('manager.category.expandSubcategories')"
			:collapse-label="t('manager.category.collapseSubcategories')"
			@toggle="categoryManagerStore.toggleExpanded(category.id)"
		/>
	</TableRow>

	<template
		v-if="
			category.subcategories.length &&
			categoryManagerStore.isExpanded(category.id)
		"
	>
		<CategoryTreeRow
			v-for="subCategory in category.subcategories"
			:key="subCategory.id"
			:category="subCategory"
			:depth="depth + 1"
		/>
	</template>
</template>
<script setup>
import TableRow from '@/components/Table/TableRow.vue';
import TableCellTreeExpand from '@/components/Table/TableCellTreeExpand.vue';
import CategoryTreeRow from '@/managers/CategoryManager/CategoryTreeRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import CategoryManagerCellName from './CategoryManagerCellName.vue';
import CategoryManagerCellAssignedTo from './CategoryManagerCellAssignedTo.vue';
import CategoryManagerCellMoreActions from './CategoryManagerCellMoreActions.vue';
import {useCategoryManagerStore} from './categoryManagerStore.js';

defineProps({
	/**
	 * The category object to display.
	 */
	category: {
		type: Object,
		required: true,
	},
	/**
	 * The depth of the category in the tree.
	 * Used for indentation.
	 */
	depth: {
		type: Number,
		default: 1,
		required: false,
	},
});

const {t} = useLocalize();

const Components = {
	CategoryManagerCellName,
	CategoryManagerCellAssignedTo,
	CategoryManagerCellMoreActions,
};
const categoryManagerStore = useCategoryManagerStore();
</script>
