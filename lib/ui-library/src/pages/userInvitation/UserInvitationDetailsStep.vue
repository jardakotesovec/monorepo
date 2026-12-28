<template>
	<div v-if="store.user?.isDisabled" class="m-8 border border-light p-4">
		<h3 class="text-xl-bold text-heading">
			{{ t('userInvitation.user.disableTitle') }}
		</h3>
		<p class="text-base-normal text-secondary">
			{{ t('userInvitation.user.disableMessage') }}
		</p>
	</div>
	<UserInvitationPerson v-if="store.user" :user="store.user" class="p-8" />
	<PkpForm
		v-else
		v-bind="store.personForm"
		:show-error-footer="false"
		@set="store.setPersonForm"
	/>
	<div class="p-8 pt-0">
		<UserInvitationRoles />
	</div>
</template>

<script setup>
import PkpForm from '@/components/Form/Form.vue';
import {useLocalize} from '@/composables/useLocalize';
import UserInvitationPerson from './UserInvitationPerson.vue';
import UserInvitationRoles from './UserInvitationRoles.vue';
import {useUserInvitationPageStore} from './userInvitationPageStore.js';

const {t} = useLocalize();
const store = useUserInvitationPageStore();
</script>
