<template>
	<PkpTable>
		<template #label>
			<h2 class="text-3xl-bold">
				{{ t('invitation.header') }} ({{ store.pagination.itemCount }})
			</h2>
		</template>
		<template #top-controls>
			<PkpButton @click="store.createInvitation()">
				{{ t('invitation.inviteToRole.btn') }}
			</PkpButton>
		</template>
		<TableHeader>
			<TableColumn v-for="column in store.columns" :key="column.component">
				<span :class="{'sr-only': column.headerSrOnly}">
					{{ column.header }}
				</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="invitation in store.invitations" :key="invitation.id">
				<component
					:is="Components[column.component] || column.component"
					v-for="column in store.columns"
					:key="column.component"
					:invitation="invitation"
				/>
			</TableRow>
		</TableBody>
	</PkpTable>
	<TablePagination
		v-if="store.pagination.itemCount"
		:pagination="store.pagination"
		@set-page="store.setCurrentPage"
	/>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserInvitationManagerCellActions from './UserInvitationManagerCellActions.vue';
import UserInvitationManagerCellAffiliation from './UserInvitationManagerCellAffiliation.vue';
import UserInvitationManagerCellEmail from './UserInvitationManagerCellEmail.vue';
import UserInvitationManagerCellName from './UserInvitationManagerCellName.vue';
import UserInvitationManagerCellRoles from './UserInvitationManagerCellRoles.vue';
import UserInvitationManagerCellStatus from './UserInvitationManagerCellStatus.vue';
import {useUserInvitationManagerStore} from './userInvitationManagerStore.js';

const Components = {
	UserInvitationManagerCellActions,
	UserInvitationManagerCellAffiliation,
	UserInvitationManagerCellEmail,
	UserInvitationManagerCellName,
	UserInvitationManagerCellRoles,
	UserInvitationManagerCellStatus,
};

const {t} = useLocalize();
const store = useUserInvitationManagerStore();
</script>
