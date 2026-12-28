<template>
	<Dropdown
		v-if="fee?.statuses.length"
		has-dropdown-icon
		:label="t('common.payments')"
	>
		<div class="w-56">
			<BuiltForm
				id="publicationFee"
				:key="version"
				:build="build"
				@success="onSaved"
			/>
			<div
				v-if="fee.status === 'unpaid' && fee.fee"
				class="space-y-2 border-t border-light px-2 py-4 text-base-normal"
			>
				<p v-if="fee.announcedAt">
					{{
						t('payment.publicationFee.announcedOn', {
							date: formatShortDate(fee.announcedAt),
						})
					}}
				</p>
				<p v-else-if="fee.requestedAt">
					{{
						t('payment.publicationFee.requestedOn', {
							date: formatShortDate(fee.requestedAt),
						})
					}}
				</p>
				<PkpButton :is-disabled="isRequesting" @click="requestFee">
					{{ t('payment.requestPublicationFee', {feeAmount: amount}) }}
				</PkpButton>
			</div>
		</div>
	</Dropdown>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Dropdown from '@/components/Dropdown/Dropdown.vue';
import BuiltForm from '@/components/Form/BuiltForm.vue';
import {useDataChanged} from '@/composables/useDataChanged';
import {useDate} from '@/composables/useDate';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';
import {loadData} from '@/utils/loadData.js';
import {sendForm} from '@/utils/sendForm.js';

/** Whether the authors paid for the publication. An editor can write it down, or let them off. */
const props = defineProps({
	submission: {type: Object, required: true},
});

const {t} = useLocalize();
const {formatShortDate} = useDate();
const {notify} = useNotify();
const {triggerDataChange} = useDataChanged(load);

const path = `submissions/${props.submission.id}/publicationFee`;

/** From the API: `{fee, status, statuses, requestedAt, announcedAt}` */
const fee = ref(null);
const version = ref(0);
async function load() {
	fee.value = (await loadData(path)) ?? fee.value;
	version.value++;
}
load();

const amount = computed(() =>
	[fee.value.fee.amount, fee.value.fee.currency].filter(Boolean).join(' '),
);

function build(form) {
	const labels = {
		waived: t('payment.waived'),
		paid: t('payment.paid'),
		unpaid: t('payment.unpaid'),
	};
	form.initEmptyForm('publicationFee', {
		action: useUrl(path).apiUrl.value,
		method: 'PUT',
	});
	form.addPage('default', {submitButton: {label: t('common.save')}});
	form.addGroup('default');
	form.addFieldOptions('status', 'radio', {
		label: t('payment.type.publication'),
		options: ['waived', 'paid', 'unpaid']
			.filter((status) => fee.value.statuses.includes(status))
			.map((status) => ({value: status, label: labels[status]})),
		value: fee.value.status,
	});
}

function onSaved(saved) {
	fee.value = saved;
	notify(t('common.changesSaved'), 'success');
	// It decides about the publication, too.
	triggerDataChange();
}

const isRequesting = ref(false);
async function requestFee() {
	isRequesting.value = true;
	const {data} = await sendForm(`${path}/request`, 'POST');
	if (data) {
		fee.value = data;
		notify(t('payment.publicationFee.requested'), 'success');
	}
	isRequesting.value = false;
}
</script>
