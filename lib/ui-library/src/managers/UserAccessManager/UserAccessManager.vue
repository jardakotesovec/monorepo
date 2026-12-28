<template>
	<FilterBar :filters="store.filters" @change="store.setFilter" />
	<PkpTable>
		<template #label>
			<h2 class="text-3xl-bold">
				{{ t('grid.user.currentUsers') }} ({{ store.pagination.itemCount }})
			</h2>
		</template>
		<template #top-controls>
			<div class="flex items-start gap-x-2">
				<component
					:is="Components[item.component] || item.component"
					v-for="item in store.topItems"
					:key="item.component"
					v-bind="item.props"
				/>
			</div>
		</template>
		<TableHeader>
			<TableColumn v-for="column in store.columns" :key="column.component">
				<span :class="{'sr-only': column.headerSrOnly}">
					{{ column.header }}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="user in store.users" :key="user.id">
				<component
					:is="Components[column.component] || column.component"
					v-for="column in store.columns"
					:key="column.component"
					:user="user"
				/>
			</TableRow>
		</TableBody>
	</PkpTable>
	<TablePagination
		:pagination="store.pagination"
		@set-page="store.setCurrentPage"
	/>
</template>

<script setup>
import FilterBar from '@/components/Filter/FilterBar.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserAccessManagerActionAdd from './UserAccessManagerActionAdd.vue';
import UserAccessManagerActionSearch from './UserAccessManagerActionSearch.vue';
import UserAccessManagerCellActions from './UserAccessManagerCellActions.vue';
import UserAccessManagerCellAffiliation from './UserAccessManagerCellAffiliation.vue';
import UserAccessManagerCellEmail from './UserAccessManagerCellEmail.vue';
import UserAccessManagerCellLastLogin from './UserAccessManagerCellLastLogin.vue';
import UserAccessManagerCellName from './UserAccessManagerCellName.vue';
import UserAccessManagerCellStartDate from './UserAccessManagerCellStartDate.vue';
import UserAccessManagerCellUserGroups from './UserAccessManagerCellUserGroups.vue';
import {useUserAccessManagerStore} from './userAccessManagerStore.js';

const Components = {
	UserAccessManagerActionAdd,
	UserAccessManagerActionSearch,
	UserAccessManagerCellActions,
	UserAccessManagerCellAffiliation,
	UserAccessManagerCellEmail,
	UserAccessManagerCellLastLogin,
	UserAccessManagerCellName,
	UserAccessManagerCellStartDate,
	UserAccessManagerCellUserGroups,
};

const {t} = useLocalize();
const store = useUserAccessManagerStore();
</script>
