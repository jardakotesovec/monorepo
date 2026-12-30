<template>
	<PkpTable :aria-label="t('doi.manager.displayName')">
		<TableHeader>
			<TableColumn>{{ t('common.type') }}</TableColumn>
			<TableColumn>{{ t('doi.manager.displayName') }}</TableColumn>
			<TableColumn>{{ t('common.status') }}</TableColumn>
			<TableColumn>
				<span class="sr-only">{{ t('common.moreActions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBody :empty-text="t('common.noItemsFound')">
			<TableRow v-for="doi in dois" :key="getDoiKey(doi)">
				<TableCell is-row-header>
					<label :for="`${uid}-${getDoiKey(doi)}`">{{ doi.label }}</label>
				</TableCell>
				<TableCell>
					<template v-if="isEditing && doi.can.update">
						<input
							:id="`${uid}-${getDoiKey(doi)}`"
							:value="typed[getDoiKey(doi)]"
							class="pkpFormField__input pkpFormField--text__input"
							type="text"
							:disabled="isDisabled"
							:aria-invalid="!!errors[getDoiKey(doi)]"
							:aria-describedby="`${uid}-${getDoiKey(doi)}-error`"
							@input="typed = {...typed, [getDoiKey(doi)]: $event.target.value}"
						/>
						<p
							v-if="errors[getDoiKey(doi)]"
							:id="`${uid}-${getDoiKey(doi)}-error`"
							class="mt-1 text-negative"
						>
							{{ errors[getDoiKey(doi)] }}
						</p>
					</template>
					<a
						v-else-if="doi.doi"
						:id="`${uid}-${getDoiKey(doi)}`"
						class="break-all text-primary hover:underline"
						:href="doi.url"
						target="_blank"
						rel="noopener"
					>
						{{ doi.doi }}
					</a>
					<span v-else :id="`${uid}-${getDoiKey(doi)}`">—</span>
				</TableCell>
				<TableCell>
					<DoiStatus :status="doi.status ?? 'needsDoi'" />
				</TableCell>
				<TableCell>
					<PkpButton
						v-if="doi.status === 'error' && doi.registrationMessage"
						is-link
						@click="showMessage(doi)"
					>
						{{ t('manager.dois.registration.viewError') }}
					</PkpButton>
					<PkpButton
						v-else-if="doi.recordUrl"
						element="a"
						is-link
						:href="doi.recordUrl"
						target="_blank"
						rel="noopener"
					>
						{{ t('manager.dois.registration.viewRecord') }}
					</PkpButton>
					<PkpButton
						v-else-if="doi.registrationMessage"
						is-link
						@click="showMessage(doi)"
					>
						{{ t('manager.dois.registration.viewRecord') }}
					</PkpButton>
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import {useId} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useModal} from '@/composables/useModal';
import {escapeHtml} from '@/utils/html';
import {getDoiKey} from './doiItems.js';
import DoiStatus from './DoiStatus.vue';

/** The DOIs of one version, or of something that has none, to read or to edit */
defineProps({
	/** From the API */
	dois: {type: Array, required: true},
	isEditing: {type: Boolean, required: true},
	isDisabled: {type: Boolean, default: false},
	/** What is wrong with what was typed, by getDoiKey() */
	errors: {type: Object, required: true},
});
/** What the fields have, by getDoiKey() */
const typed = defineModel('typed', {type: Object, required: true});

const {t} = useLocalize();
const {openDialog} = useModal();
const uid = useId();

/** What the agency has answered. It can be some lines of XML. */
function showMessage({status, registrationMessage, registrationAgencyTitle}) {
	const isError = status === 'error';
	const preamble = isError
		? `<p>${t('manager.dois.registrationAgency.errorMessagePreamble', {
				registrationAgency: escapeHtml(registrationAgencyTitle ?? ''),
			})}</p>`
		: '';
	openDialog({
		title: isError
			? t('manager.dois.registration.viewError.title')
			: t('manager.dois.registration.viewRecord.title'),
		message: `${preamble}<pre class="whitespace-pre-wrap">${escapeHtml(registrationMessage)}</pre>`,
		modalStyle: isError ? 'negative' : 'primary',
		actions: [{label: t('common.ok'), callback: (close) => close()}],
	});
}
</script>
