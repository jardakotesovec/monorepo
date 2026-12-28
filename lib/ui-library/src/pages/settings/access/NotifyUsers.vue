<template>
	<p v-if="isQueued" role="status">
		<Icon icon="Complete" class="h-5 w-5 text-success" :inline="true" />
		{{ t('manager.setup.notifyUsers.queued') }}
		<PkpButton is-link @click="isQueued = false">
			{{ t('manager.setup.notifyUsers.sendAnother') }}
		</PkpButton>
	</p>
	<BuiltForm
		v-else
		id="notifyUsers"
		:build="build"
		@success="isQueued = true"
	/>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useFetch} from '@/composables/useFetch';
import {escapeHtml} from '@/utils/html';
import {useLocalize} from '@/composables/useLocalize';
import {useMessageFields} from '@/composables/useMessageFields';
import {useModal} from '@/composables/useModal';
import {useUrl} from '@/composables/useUrl';
import {useSessionStore} from '@/stores/sessionStore';

const {t, localize} = useLocalize();
const {openDialog} = useModal();
const {addMessageFields} = useMessageFields();
const session = useSessionStore();

const isQueued = ref(false);

async function build(form) {
	const {data: userGroups, fetch: fetchUserGroups} = useFetch(
		useUrl('userGroups').apiUrl,
	);
	await fetchUserGroups();

	form.initEmptyForm('notifyUsers', {customSubmit: confirmAndSend});
	form.addPage('default', {
		submitButton: {label: t('manager.setup.notifyUsers.send')},
	});
	form.addGroup('default');
	form.addFieldOptions('userGroupIds', 'checkbox', {
		label: t('user.roles'),
		description: t('manager.setup.notifyUsers.description'),
		isRequired: true,
		options: (userGroups.value?.data ?? [])
			.filter(({receivesBulkEmail}) => receivesBulkEmail)
			.map(({id, name}) => ({value: id, label: escapeHtml(localize(name))})),
		value: [],
	});
	addMessageFields(form, {bodyLabel: t('email.email')});
	form.addFieldOptions('copyToSender', 'checkbox', {
		label: t('userAccess.copyOfEmail'),
		options: [
			{
				value: true,
				label: t('manager.setup.notifyUsers.copyDetails', {
					email: session.user.email,
				}),
			},
		],
		value: false,
	});
}

/** An email to many people cannot be taken back, so the user sees first how many get it. */
async function confirmAndSend(values) {
	const {userGroupIds, copyToSender} = values;
	const {
		data: recipients,
		fetch,
		validationError,
	} = useFetch(useUrl('bulkEmails/recipients').apiUrl, {
		query: {userGroupIds, ...(copyToSender && {copyToSender: 1})},
		expectValidationError: true,
	});
	await fetch();
	if (!recipients.value) {
		return {validationError: validationError.value};
	}
	if (!(await confirm(recipients.value.data.count))) {
		return {};
	}

	const {
		fetch: send,
		isSuccess,
		validationError: sendError,
	} = useFetch(useUrl('bulkEmails').apiUrl, {
		method: 'POST',
		body: values,
		expectValidationError: true,
	});
	await send();

	return {
		data: isSuccess.value ? {} : null,
		validationError: sendError.value,
	};
}

function confirm(total) {
	return new Promise((resolve) => {
		openDialog({
			title: t('manager.setup.notifyUsers.send'),
			message: t('manager.setup.notifyUsers.confirm', {total}),
			modalStyle: 'primary',
			actions: [
				{
					label: t('manager.setup.notifyUsers.send'),
					isPrimary: true,
					callback: (close) => {
						resolve(true);
						close();
					},
				},
				{
					label: t('common.cancel'),
					isWarnable: true,
					callback: (close) => close(),
				},
			],
			// Whatever way it was closed. After the first answer this has no effect.
			close: () => resolve(false),
		});
	});
}
</script>
