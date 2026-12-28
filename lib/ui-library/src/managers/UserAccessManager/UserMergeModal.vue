<template>
	<SideModalBody>
		<template #title>{{ t('grid.action.mergeUser') }}</template>
		<template #description>{{ user.name }} ({{ user.username }})</template>
		<SideModalLayoutBasic>
			<p class="mb-4">{{ t('manager.people.mergeUsers.into.description') }}</p>
			<PkpTable>
				<template #label>{{ t('grid.user.mergeUsers.allUsers') }}</template>
				<template #top-controls>
					<div class="flex items-start gap-x-2">
						<FieldSelect
							name="userGroupId"
							form-id="mergeUsers"
							:label="t('userInvitation.roleTable.role')"
							:options="roleOptions"
							:value="userGroupId"
							@change="(name, prop, value) => setRole(value)"
						/>
						<Search
							class="mt-6"
							:search-phrase="searchPhrase"
							:search-label="t('common.search')"
							@search-phrase-changed="setSearchPhrase"
						/>
					</div>
					<label class="mt-4 flex items-center gap-2 text-base-normal">
						<input
							type="checkbox"
							:checked="includesWithoutRole"
							:disabled="!!userGroupId"
							@change="({target}) => includeWithoutRole(target.checked)"
						/>
						{{ t('user.noRoles.selectUsersWithoutRoles') }}
					</label>
				</template>
				<TableHeader>
					<TableColumn>{{ t('common.name') }}</TableColumn>
					<TableColumn>{{ t('user.username') }}</TableColumn>
					<TableColumn>{{ t('about.contact.email') }}</TableColumn>
					<TableColumn>{{ t('user.roles') }}</TableColumn>
					<TableColumn>
						<span class="sr-only">{{ t('common.moreActions') }}</span>
					</TableColumn>
				</TableHeader>
				<TableBody>
					<TableRow v-for="candidate in items" :key="candidate.id">
						<TableCell is-row-header>{{ candidate.name }}</TableCell>
						<TableCell>{{ candidate.username }}</TableCell>
						<TableCell>{{ candidate.email }}</TableCell>
						<UserAccessManagerCellUserGroups :user="candidate" />
						<TableCell fit-content>
							<PkpButton
								v-if="candidate.can.receiveMerge"
								:aria-label="
									t('userAccess.mergeInto', {name: candidate.username})
								"
								@click="onChosen(candidate)"
							>
								{{ t('grid.user.mergeUsers.mergeIntoUser') }}
							</PkpButton>
						</TableCell>
					</TableRow>
				</TableBody>
			</PkpTable>
			<TablePagination
				:pagination="pagination"
				@set-page="(page) => (currentPage = page)"
			/>
		</SideModalLayoutBasic>
	</SideModalBody>
</template>

<script setup>
import {computed, ref, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import FieldSelect from '@/components/Form/fields/FieldSelect.vue';
import SideModalBody from '@/components/Modal/SideModalBody.vue';
import SideModalLayoutBasic from '@/components/Modal/SideModalLayoutBasic.vue';
import Search from '@/components/Search/Search.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TablePagination from '@/components/Table/TablePagination.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useFetch} from '@/composables/useFetch';
import {useFetchPaginated} from '@/composables/useFetchPaginated';
import {useLocalize} from '@/composables/useLocalize';
import {useUrl} from '@/composables/useUrl';
import UserAccessManagerCellUserGroups from './UserAccessManagerCellUserGroups.vue';

const props = defineProps({
	/** The account that will be gone */
	user: {type: Object, required: true},
	/** Is called with the account that shall stay, and asks whether it is meant. */
	onChosen: {type: Function, required: true},
});

const {t, localize} = useLocalize();

const currentPage = ref(1);
const searchPhrase = ref('');
const userGroupId = ref('');
/** Whoever is looked for by a role has one. */
const includesWithoutRole = ref(false);

const {data: userGroups, fetch: fetchUserGroups} = useFetch(
	useUrl('userGroups').apiUrl,
);
fetchUserGroups();
const roleOptions = computed(() => [
	{value: '', label: t('grid.user.allRoles')},
	...(userGroups.value?.data ?? []).map(({id, name}) => ({
		value: id,
		label: localize(name),
	})),
]);

const {items, pagination, fetch} = useFetchPaginated(useUrl('users').apiUrl, {
	currentPage,
	pageSize: 25,
	query: computed(() => ({
		exceptId: props.user.id,
		...(searchPhrase.value && {search: searchPhrase.value}),
		...(userGroupId.value
			? {userGroupIds: [userGroupId.value]}
			: includesWithoutRole.value && {includeWithoutRole: true}),
	})),
});
watch(
	[currentPage, searchPhrase, userGroupId, includesWithoutRole],
	() => fetch(),
	{immediate: true},
);

function setSearchPhrase(phrase) {
	searchPhrase.value = phrase;
	currentPage.value = 1;
}

function includeWithoutRole(isIncluded) {
	includesWithoutRole.value = isIncluded;
	currentPage.value = 1;
}

function setRole(id) {
	userGroupId.value = id;
	currentPage.value = 1;
}
</script>
