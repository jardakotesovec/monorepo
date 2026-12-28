<template>
	<div class="space-y-8">
		<div><UserInvitationManager /></div>
		<div><UserAccessManager /></div>
	</div>
</template>

<script setup>
import UserAccessManager from '@/managers/UserAccessManager/UserAccessManager.vue';
import UserInvitationManager from '@/managers/UserInvitationManager/UserInvitationManager.vue';
</script>
