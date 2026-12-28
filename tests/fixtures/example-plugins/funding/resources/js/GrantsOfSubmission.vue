<template>
	<PkpItemTable
		:label="t('plugins.funding.grants')"
		:items="items"
		:columns="getGrantColumns()"
		:get-item-title="({funder}) => funder"
		:get-item-actions="getActions"
		:is-loading="isLoading"
		:empty-text="t('plugins.funding.grants.empty')"
		@action="(name, grant) => actions[name](grant)"
	>
		<template v-if="canUpdate" #top-controls>
			<PkpButton @click="openGrantForm()">
				{{ t('plugins.funding.grant.add') }}
			</PkpButton>
		</template>
	</PkpItemTable>
</template>

<script setup>
import {getGrantColumns} from './grantColumns.js';

const props = defineProps({
	submission: {type: Object, required: true},
	publication: {type: Object, required: true},
});

const {t} = pkp.modules.useLocalize.useLocalize();
const {useUrl} = pkp.modules.useUrl;
const {escapeHtml} = pkp.modules.html;
const {confirmRequest} = pkp.modules.useConfirmedRequest.useConfirmedRequest();

const path = `plugins/funding/submissions/${props.submission.id}/grants`;
const {items, isLoading, changed, openPartForm, confirmDeletePart} =
	pkp.modules.useSubmissionParts.useSubmissionParts(path);

const canUpdate = props.submission.can.updateFunders;
const getActions = ({can}) => [
	...(can.confirm
		? [{name: 'confirm', label: t('plugins.funding.grant.confirm')}]
		: []),
	...(canUpdate
		? [
				{name: 'edit', label: t('common.edit'), icon: 'Edit'},
				{
					name: 'delete',
					label: t('common.delete'),
					icon: 'Cancel',
					isWarnable: true,
				},
			]
		: []),
];
const actions = {
	confirm: confirmGrant,
	edit: openGrantForm,
	delete: (grant) =>
		confirmDeletePart(grant, {
			title: t('common.delete'),
			message: t('plugins.funding.grant.delete', {
				funder: escapeHtml(grant.funder),
			}),
			confirmLabel: t('common.delete'),
		}),
};

function confirmGrant({id, funder}) {
	confirmRequest({
		title: t('plugins.funding.grant.confirm'),
		message: t('plugins.funding.grant.confirm.question', {
			funder: escapeHtml(funder),
		}),
		path: `${path}/${id}/confirm`,
		method: 'POST',
		modalStyle: 'primary',
		onDone: changed,
	});
}

function openGrantForm(grant) {
	openPartForm({
		id: 'fundingGrant',
		title: t(`plugins.funding.grant.${grant ? 'edit' : 'add'}`),
		build: (form) => buildGrantForm(form, grant),
	});
}

function buildGrantForm(form, grant) {
	form.initEmptyForm('fundingGrant', {
		action: useUrl(grant ? `${path}/${grant.id}` : path).apiUrl.value,
		method: grant ? 'PATCH' : 'POST',
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldText('funder', {
		label: t('plugins.funding.grant.funder'),
		isRequired: true,
		value: grant?.funder ?? '',
	});
	form.addFieldText('number', {
		label: t('plugins.funding.grant.number'),
		value: grant?.number ?? '',
	});
	form.addFieldDate('reportDueDate', {
		label: t('plugins.funding.grant.reportDueDate'),
		value: grant?.reportDueDate ?? '',
	});
	form.addFieldDate('reportDate', {
		label: t('plugins.funding.grant.reportDate'),
		value: grant?.reportDate ?? '',
	});
}
</script>
