<template>
	<div class="text-sm-normal text-secondary">
		{{ localize(participant.userGroup.name) }}
	</div>
</template>

<script setup>
import {localize} from '@/utils/i18n';

defineProps({participant: {type: Object, required: true}});
</script>
