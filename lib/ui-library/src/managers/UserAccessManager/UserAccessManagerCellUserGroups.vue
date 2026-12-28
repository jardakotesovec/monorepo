<template>
	<TableCell>
		<div v-for="role in roles" :key="role.id">
			{{ localize(role.name) }}
			<span v-if="!role.isActive" class="text-secondary">
				({{ t('userAccess.roleBeginsLater') }})
			</span>
		</div>
		<span v-if="!roles.length" class="text-secondary">
			{{ t('userAccess.noCurrentRole') }}
		</span>
	</TableCell>
</template>

<script setup>
import {computed} from 'vue';
import TableCell from '@/components/Table/TableCell.vue';
import {useLocalize} from '@/composables/useLocalize';
import {getPresentRoles} from './userRoles.js';

const props = defineProps({user: {type: Object, required: true}});

const {t, localize} = useLocalize();
const roles = computed(() => getPresentRoles(props.user));
</script>
