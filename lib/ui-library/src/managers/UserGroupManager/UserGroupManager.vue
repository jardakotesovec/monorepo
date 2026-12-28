<template>
	<PkpTable>
		<template #label>
			<h2 class="text-3xl-bold">{{ t('grid.roles.currentRoles') }}</h2>
		</template>
		<template #description>
			<p v-strip-unsafe-html="t('settings.roles.gridDescription')"></p>
		</template>
		<template #top-controls>
			<PkpButton @click="store.addUserGroup()">
				{{ t('grid.roles.add') }}
			</PkpButton>
		</template>
		<TableHeader>
			<TableColumn v-for="column in store.columns" :key="column.id">
				<span :class="{'sr-only': column.headerSrOnly}">
					{{ column.header }}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="userGroup in store.userGroups" :key="userGroup.id">
				<component
					:is="Components[column.component] || column.component"
					v-for="column in store.columns"
					:key="column.id"
					:user-group="userGroup"
					v-bind="column.props"
				/>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserGroupManagerCellActions from './UserGroupManagerCellActions.vue';
import UserGroupManagerCellLevel from './UserGroupManagerCellLevel.vue';
import UserGroupManagerCellName from './UserGroupManagerCellName.vue';
import UserGroupManagerCellStage from './UserGroupManagerCellStage.vue';
import {useUserGroupManagerStore} from './userGroupManagerStore.js';

const Components = {
	UserGroupManagerCellActions,
	UserGroupManagerCellLevel,
	UserGroupManagerCellName,
	UserGroupManagerCellStage,
};

const {t} = useLocalize();
const store = useUserGroupManagerStore();
</script>
