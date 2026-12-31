<template>
	<p class="mb-4">{{ t('account.token.description') }}</p>
	<Notification v-if="newToken" class="mb-4" role="status">
		<p>{{ t('account.token.created') }}</p>
		<p class="my-2">
			<code class="break-all" data-cy="new-token">{{ newToken }}</code>
		</p>
		<PkpButton @click="copy">
			{{ isCopied ? t('account.token.copied') : t('account.token.copy') }}
		</PkpButton>
	</Notification>
	<PkpTable>
		<template #label>
			<h2 class="text-xl-bold">{{ t('account.token.tokens') }}</h2>
		</template>
		<template #top-controls>
			<PkpButton @click="createToken">
				{{ t('account.token.create') }}
			</PkpButton>
		</template>
		<TableHeader>
			<TableColumn>{{ t('common.name') }}</TableColumn>
			<TableColumn>{{ t('account.token.dateCreated') }}</TableColumn>
			<TableColumn>{{ t('account.token.dateLastUsed') }}</TableColumn>
			<TableColumn>{{ t('account.token.dateExpires') }}</TableColumn>
			<TableColumn>
				<span class="sr-only">{{ t('common.moreActions') }}</span>
			</TableColumn>
		</TableHeader>
		<TableBody>
			<TableRow v-if="data?.meta.hasLegacyKey">
				<TableCell is-row-header :colspan="4">
					{{ t('account.token.legacy') }}
				</TableCell>
				<TableCell fit-content>
					<PkpButton
						:is-warnable="true"
						:aria-label="
							t('common.deleteWithName', {name: t('account.token.legacy')})
						"
						@click="deleteToken('legacy')"
					>
						{{ t('common.delete') }}
					</PkpButton>
				</TableCell>
			</TableRow>
			<TableRow v-for="token in data?.data ?? []" :key="token.id">
				<TableCell is-row-header>{{ token.name }}</TableCell>
				<TableCell>{{ formatDay(token.createdAt) }}</TableCell>
				<TableCell>{{ formatDay(token.lastUsedAt) }}</TableCell>
				<TableCell>{{ formatDay(token.expiresAt) }}</TableCell>
				<TableCell fit-content>
					<PkpButton
						:is-warnable="true"
						:aria-label="t('common.deleteWithName', {name: token.name})"
						@click="deleteToken(token.id)"
					>
						{{ t('common.delete') }}
					</PkpButton>
				</TableCell>
			</TableRow>
		</TableBody>
	</PkpTable>
</template>

<script setup>
import {ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Notification from '@/components/Notification/Notification.vue';
import PkpTable from '@/components/Table/Table.vue';
import TableBody from '@/components/Table/TableBody.vue';
import TableCell from '@/components/Table/TableCell.vue';
import TableColumn from '@/components/Table/TableColumn.vue';
import TableHeader from '@/components/Table/TableHeader.vue';
import TableRow from '@/components/Table/TableRow.vue';
import {useConfirmedRequest} from '@/composables/useConfirmedRequest';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useFormModal} from '@/composables/useFormModal';
import {useLocalize} from '@/composables/useLocalize';
import {useNotify} from '@/composables/useNotify';
import {useUrl} from '@/composables/useUrl';

const {t} = useLocalize();
const {formatShortDate} = useDate();
const {openForm} = useFormModal();
const {confirmRequest} = useConfirmedRequest();
const {notify} = useNotify();

const {apiUrl} = useUrl('me/tokens');
const {data, fetch} = useFetch(apiUrl);
fetch();

/** Is shown once. The server keeps only what it needs to recognize it. */
const newToken = ref(null);
const isCopied = ref(false);

function createToken() {
	openForm({
		id: 'profile_token',
		title: t('account.token.create'),
		message: t('common.changesSaved'),
		build: ({initEmptyForm, addPage, addGroup, addFieldText}) => {
			initEmptyForm('profile_token', {
				action: apiUrl.value,
				method: 'POST',
				toRequest: ({name, expiresAt}) => ({
					name,
					expiresAt: expiresAt || null,
				}),
			});
			addPage('default', {submitButton: {label: t('account.token.create')}});
			addGroup('default');
			addFieldText('name', {
				label: t('common.name'),
				description: t('account.token.name.description'),
				isRequired: true,
				value: '',
			});
			addFieldText('expiresAt', {
				label: t('account.token.dateExpires'),
				description: t('account.token.dateExpires.description'),
				inputType: 'date',
				value: '',
			});
		},
		onSaved: ({token}) => {
			newToken.value = token;
			isCopied.value = false;
			return fetch();
		},
	});
}

async function copy() {
	await navigator.clipboard.writeText(newToken.value);
	isCopied.value = true;
}

function deleteToken(id) {
	confirmRequest({
		title: t('account.token.delete'),
		message: t('user.apiKey.removeWarning'),
		path: `me/tokens/${id}`,
		confirmLabel: t('common.delete'),
		onDone: () => {
			newToken.value = null;
			notify(t('common.changesSaved'), 'success');
			return fetch();
		},
	});
}

function formatDay(date) {
	return date ? formatShortDate(date) : '—';
}
</script>
