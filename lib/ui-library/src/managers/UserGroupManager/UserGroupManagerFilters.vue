<template>
	<div class="mb-4 flex flex-wrap gap-4 bg-secondary p-4">
		<FieldSelect
			name="stage"
			form-id="userGroupFilter"
			:label="t('grid.userGroup.filter.listRoles')"
			:options="stageOptions"
			:value="store.filters.stage"
			@change="(name, prop, value) => (store.filters.stage = value)"
		/>
		<FieldSelect
			name="role"
			form-id="userGroupFilter"
			:label="t('grid.userGroup.filter.permissionLevel')"
			:options="roleOptions"
			:value="store.filters.role"
			@change="(name, prop, value) => (store.filters.role = value)"
		/>
	</div>
</template>

<script setup>
import FieldSelect from '@/components/Form/fields/FieldSelect.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useRoleLevels} from './roleLevels.js';
import {useUserGroupManagerStore} from './userGroupManagerStore.js';

const {t} = useLocalize();
const store = useUserGroupManagerStore();
const {getLevels, getStages} = useRoleLevels();

const stageOptions = [
	{value: '', label: t('grid.userGroup.allStages')},
	...getStages().map(({id, name}) => ({value: id, label: name})),
];
const roleOptions = [
	{value: '', label: t('grid.user.allPermissionLevels')},
	...getLevels().map(({role, name}) => ({value: role, label: name})),
];
</script>
