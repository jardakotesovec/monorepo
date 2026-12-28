<template>
	<DialogBody>
		<p>
			{{
				t('invitation.cancelInvite.message', {
					givenName: invitation.name ?? invitation.email,
					familyName: '',
				})
			}}
		</p>
		<dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-2 gap-y-1">
			<template v-for="{label, value} in details" :key="label">
				<dt class="font-bold">{{ label }}</dt>
				<dd style="overflow-wrap: anywhere">{{ value }}</dd>
			</template>
		</dl>
	</DialogBody>
</template>

<script setup>
import {computed} from 'vue';
import DialogBody from '@/components/Modal/DialogBody.vue';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({invitation: {type: Object, required: true}});

const {t, localize} = useLocalize();
const {formatShortDate} = useDate();

const details = computed(() => {
	const {email, roles, sentAt, affiliation} = props.invitation;

	return [
		{label: t('user.email'), value: email},
		{
			label: t('userInvitation.roleTable.role'),
			value: roles
				.map(({name}) => localize(name))
				.join(t('common.commaListSeparator')),
		},
		{
			label: t('common.status'),
			value: t('userInvitation.status.invited', {
				date: formatShortDate(sentAt),
			}),
		},
		{label: t('user.affiliation'), value: localize(affiliation)},
	].filter(({value}) => value);
});
</script>
