<template>
	<PkpTable :show-spinner="taskTemplateManagerStore.isLoading">
		<template #label>
			<h3>{{ t('taskTemplates.title') }}</h3>
		</template>
		<template #description>{{ t('taskTemplates.description') }}</template>
		<TableHeader>
			<TableColumn
				v-for="(column, i) in taskTemplateManagerStore.columns"
				:key="i"
				:no-text-wrap="false"
			>
				<span :class="{'sr-only': column.headerSrOnly}">
					{{ column.header }}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRowGroupWrapper
				v-for="stage in taskTemplateManagerStore.stages"
				:key="stage.id"
				:empty-text="
					taskTemplateManagerStore.isLoading
						? t('common.loading')
						: t('grid.noItems')
				"
			>
				<TableRow>
					<TableRowGroup>
						<span class="text-lg-bold">{{ stage.name }}</span>
						<template #action>
							<PkpButton
								is-link
								:aria-label="`${t('taskTemplates.add')}: ${stage.name}`"
								@click="taskTemplateManagerStore.templateAdd(stage)"
							>
								{{ t('taskTemplates.add') }}
							</PkpButton>
						</template>
					</TableRowGroup>
				</TableRow>
				<TableRow
					v-for="template in stage.templates"
					:key="template.id"
					:striped="false"
				>
					<component
						:is="Components[column.component] || column.component"
						v-for="(column, i) in taskTemplateManagerStore.columns"
						:key="i"
						:item="template"
						v-bind="column.props"
						@action="(name) => taskTemplateManagerStore[name](template)"
					></component>
				</TableRow>
			</TableRowGroupWrapper>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import ItemTableCellSwitch from '@/components/ItemTable/ItemTableCellSwitch.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import TableRowGroup from '@/components/Table/TableRowGroup.vue';
import TableRowGroupWrapper from '@/components/Table/TableRowGroupWrapper.vue';
import {useLocalize} from '@/composables/useLocalize';
import TaskTemplateManagerCellActions from './TaskTemplateManagerCellActions.vue';
import TaskTemplateManagerCellName from './TaskTemplateManagerCellName.vue';
import {useTaskTemplateManagerStore} from './taskTemplateManagerStore.js';

const Components = {
	ItemTableCellSwitch,
	TaskTemplateManagerCellActions,
	TaskTemplateManagerCellName,
};

const {t} = useLocalize();
const taskTemplateManagerStore = useTaskTemplateManagerStore();
</script>
