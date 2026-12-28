<template>
	<PkpTable>
		<template #label>
			<h3 class="text-xl-bold">{{ t('user.roles') }}</h3>
		</template>
		<TableHeader>
			<TableColumn>{{ t('userInvitation.roleTable.role') }}</TableColumn>
			<TableColumn>{{ t('userInvitation.roleTable.startDate') }}</TableColumn>
			<TableColumn>{{ t('userInvitation.roleTable.endDate') }}</TableColumn>
			<TableColumn v-if="store.isMastheadByRole">
				{{ t('userInvitation.roleTable.journalMasthead') }}
			</TableColumn>
			<TableColumn>
				<span class="sr-only">{{ t('common.moreActions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-for="role in store.user?.roles ?? []" :key="`has${role.id}`">
				<TableCell is-row-header>{{ localize(role.name) }}</TableCell>
				<TableCell>{{ formatDay(role.startDate) }}</TableCell>
				<TableCell>{{ formatDay(role.endDate) }}</TableCell>
				<TableCell v-if="store.isMastheadByRole">
					<span v-if="role.role === 'reviewer'">{{ reviewerMasthead }}</span>
					<span v-else-if="role.hasEnded">
						{{
							role.isOnMasthead
								? mastheadOptions[0].label
								: mastheadOptions[1].label
						}}
					</span>
					<FieldSelect
						v-else
						:key="store.mastheadKey"
						name="isOnMasthead"
						size="large"
						:form-id="`role${role.id}`"
						:label="t('invitation.role.masthead')"
						:options="mastheadOptions"
						:value="!!role.isOnMasthead"
						@change="(name, prop, value) => store.setMasthead(role, value)"
					/>
				</TableCell>
				<TableCell>
					<span
						v-if="role.hasEnded"
						class="block rounded bg-[#fbe7f1] p-2 text-center text-lg-semibold"
					>
						{{ t('invitation.removeRoles') }}
					</span>
					<PkpButton
						v-else
						:is-warnable="true"
						:aria-label="
							t('userAccess.removeRole', {name: localize(role.name)})
						"
						@click="store.removeRole(role)"
					>
						{{ t('invitation.role.removeRole.button') }}
					</PkpButton>
				</TableCell>
			</TableRow>
			<TableRow v-for="(row, index) in store.rows" :key="`offer${row.key}`">
				<TableCell>
					<FieldSelect
						name="userGroupId"
						size="large"
						:form-id="`offer${row.key}`"
						:label="t('invitation.role.selectRole')"
						:is-required="true"
						:options="getRoleOptions(row)"
						:value="row.userGroupId"
						:all-errors="getErrors(index, 'userGroupId')"
						@change="
							(name, prop, value) => store.changeRow(index, {[name]: value})
						"
					/>
				</TableCell>
				<TableCell>
					<FieldText
						name="startDate"
						size="small"
						:form-id="`offer${row.key}`"
						:label="t('invitation.role.dateStart')"
						input-type="date"
						:is-required="true"
						:value="row.startDate"
						:all-errors="getErrors(index, 'startDate')"
						@change="
							(name, prop, value) => store.changeRow(index, {[name]: value})
						"
					/>
				</TableCell>
				<TableCell>—</TableCell>
				<TableCell v-if="store.isMastheadByRole">
					<span v-if="isReviewer(row)">{{ reviewerMasthead }}</span>
					<FieldSelect
						v-else
						name="isOnMasthead"
						size="large"
						:form-id="`offer${row.key}`"
						:label="t('invitation.role.masthead')"
						:is-required="true"
						:options="[{value: '', label: ''}, ...mastheadOptions]"
						:value="row.isOnMasthead ?? ''"
						:all-errors="getErrors(index, 'isOnMasthead')"
						@change="
							(name, prop, value) => store.changeRow(index, {[name]: value})
						"
					/>
				</TableCell>
				<TableCell>
					<PkpButton
						v-if="store.canRemoveRow"
						:is-warnable="true"
						@click="store.removeRow(index)"
					>
						{{ t('invitation.role.removeRole.button') }}
					</PkpButton>
				</TableCell>
			</TableRow>
		</TableBody>
		<template #bottom-controls>
			<PkpButton :is-disabled="!store.canAddRow" @click="store.addRow()">
				{{ t('invitation.role.addRole.button') }}
			</PkpButton>
		</template>
	</PkpTable>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldSelect from '@/components/Form/fields/FieldSelect.vue';
import FieldText from '@/components/Form/fields/FieldText.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useSessionStore} from '@/stores/sessionStore';
import {getAvailableUserGroups} from './offeredRoles.js';
import {useUserInvitationPageStore} from './userInvitationPageStore.js';

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();
const {features} = useSessionStore().journal;
const store = useUserInvitationPageStore();

const mastheadOptions = [
	{value: true, label: t('invitation.masthead.show')},
	{value: false, label: t('invitation.masthead.hidden')},
];
/** For reviewers the journal decides, for all of them. */
const reviewerMasthead = computed(() =>
	features.enrollmentMastheadReviewers
		? t('invitation.masthead.show')
		: t('invitation.masthead.hidden'),
);

function isReviewer({userGroupId}) {
	return (
		store.userGroups.find(({id}) => id === userGroupId)?.role === 'reviewer'
	);
}

function getRoleOptions(row) {
	return [
		{value: '', label: ''},
		...getAvailableUserGroups(
			store.userGroups,
			store.user?.roles ?? [],
			store.rows,
			row,
		).map(({id, name}) => ({value: id, label: localize(name)})),
	];
}

function getErrors(index, field) {
	const errors = store.errors[`userGroups.${index}.${field}`];
	return errors ? {[field]: errors} : {};
}

function formatDay(date) {
	return date ? formatShortDate(date) : '—';
}
</script>
