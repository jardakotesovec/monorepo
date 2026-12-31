<template>
	<h1 class="app__pageHeading">
		{{ t('plugins.importexport.doaj.articles') }}
	</h1>
	<p
		v-if="data?.notice"
		v-strip-unsafe-html="data.notice"
		class="text-base-normal mb-4"
	></p>
	<p class="text-base-normal mb-4">
		<a
			class="text-primary underline"
			href="https://doaj.org/apply/"
			target="_blank"
			rel="noopener"
		>
			{{ t('plugins.importexport.doaj.export.contact') }}
		</a>
	</p>
	<div class="mb-4 flex flex-wrap items-end gap-4">
		<PkpFieldSelect
			name="status"
			form-id="doajFilter"
			:label="t('common.status')"
			:options="statuses"
			:value="status"
			@change="(name, prop, value) => filter(() => (status = value))"
		/>
		<PkpFieldSelect
			name="issue"
			form-id="doajFilter"
			:label="t('issue.issue')"
			:options="issues"
			:value="issueId"
			@change="(name, prop, value) => filter(() => (issueId = value))"
		/>
		<PkpSearch
			:search-phrase="search"
			@search-phrase-changed="(phrase) => filter(() => (search = phrase))"
		/>
	</div>
	<PkpTable :show-spinner="isLoading">
		<template #label>{{ t('article.articles') }}</template>
		<template #top-controls>
			<div class="flex flex-wrap justify-end gap-2">
				<PkpButton
					:is-disabled="!canRegister || !chosen.length"
					@click="send('register')"
				>
					{{ t('plugins.importexport.common.action.register') }}
				</PkpButton>
				<PkpButton
					:is-disabled="!chosen.length"
					@click="send('markRegistered')"
				>
					{{ t('plugins.importexport.common.action.markRegistered') }}
				</PkpButton>
			</div>
		</template>
		<PkpTableHeader>
			<PkpTableColumn>
				<span class="sr-only">{{ t('common.select') }}</span>
			</PkpTableColumn>
			<PkpTableColumn>{{ t('common.id') }}</PkpTableColumn>
			<PkpTableColumn>{{ t('article.article') }}</PkpTableColumn>
			<PkpTableColumn>{{ t('issue.issue') }}</PkpTableColumn>
			<PkpTableColumn>{{ t('common.status') }}</PkpTableColumn>
		</PkpTableHeader>
		<PkpTableBody
			:empty-text="isLoading ? t('common.loading') : t('common.noItemsFound')"
		>
			<PkpTableRow v-for="article in articles" :key="article.publicationId">
				<PkpTableCellSelect
					:checked="chosen.includes(article.publicationId)"
					:labelled-by="`doaj-${article.publicationId} doaj-version-${article.publicationId}`"
					@change="(isChosen) => choose(article.publicationId, isChosen)"
				/>
				<PkpTableCell>{{ article.submissionId }}</PkpTableCell>
				<PkpTableCell is-row-header>
					<router-link
						:id="`doaj-${article.publicationId}`"
						class="text-primary hover:underline"
						:to="{
							name: 'dashboard.editorial',
							query: {workflowSubmissionId: article.submissionId},
						}"
					>
						{{ article.title }}
					</router-link>
					<div
						v-if="data.hasVersions"
						:id="`doaj-version-${article.publicationId}`"
						class="text-sm-normal"
					>
						{{ article.version }}
					</div>
					<div class="text-sm-normal text-secondary">
						{{ article.authorsShort }}
					</div>
				</PkpTableCell>
				<PkpTableCell>{{ article.issue?.identification }}</PkpTableCell>
				<PkpTableCell>
					<a
						v-if="article.recordUrl"
						class="text-primary underline"
						:href="article.recordUrl"
					>
						{{ article.statusLabel }}
					</a>
					<template v-else>{{ article.statusLabel }}</template>
					<div v-if="article.message" class="text-sm-normal text-negative">
						{{ article.message }}
					</div>
				</PkpTableCell>
			</PkpTableRow>
		</PkpTableBody>
	</PkpTable>
	<PkpTablePagination
		v-if="pagination.itemCount"
		:pagination="pagination"
		@set-page="(page) => (currentPage = page)"
	/>
</template>

<script setup>
import {computed, ref, watch} from 'vue';

const {useFetch} = pkp.modules.useFetch;
const {useUrl} = pkp.modules.useUrl;
const {t} = pkp.modules.useLocalize.useLocalize();
const {notify} = pkp.modules.useNotify.useNotify();

const statuses = [
	{value: '', label: t('plugins.importexport.common.status.any')},
	{
		value: 'notDeposited',
		label: t('plugins.importexport.common.status.notDeposited'),
	},
	{
		value: 'submitted',
		label: t('plugins.importexport.common.status.submitted'),
	},
	{
		value: 'registered',
		label: t('plugins.importexport.common.status.registered'),
	},
	{
		value: 'markedRegistered',
		label: t('plugins.importexport.common.status.markedRegistered'),
	},
	{value: 'needsSync', label: t('plugins.importexport.common.status.stale')},
	{value: 'failed', label: t('plugins.importexport.common.status.error')},
];

const status = ref('');
const issueId = ref('');
const search = ref('');
const currentPage = ref(1);
const chosen = ref([]);

const {
	data,
	items: articles,
	pagination,
	isLoading,
	fetch: load,
} = pkp.modules.useFetchPaginated.useFetchPaginated(
	useUrl('plugins/doaj/articles').apiUrl,
	{
		currentPage,
		pageSize: 30,
		query: computed(() => ({
			...(status.value && {status: status.value}),
			...(issueId.value && {issueIds: [issueId.value]}),
			...(search.value && {search: search.value}),
		})),
	},
);
const canRegister = computed(() => !!data.value?.can.register);
const issues = computed(() => [
	{value: '', label: t('plugins.importexport.common.filter.issue')},
	...(data.value?.issues ?? []).map(({id, label}) => ({value: id, label})),
]);

watch(
	[status, issueId, search, currentPage],
	() => {
		chosen.value = [];
		load();
	},
	{immediate: true},
);

/** The first page of what is asked for now. */
function filter(change) {
	change();
	currentPage.value = 1;
}

function choose(publicationId, isChosen) {
	chosen.value = isChosen
		? [...chosen.value, publicationId]
		: chosen.value.filter((id) => id !== publicationId);
}

async function send(action) {
	const {
		data: result,
		fetch,
		isSuccess,
	} = useFetch(useUrl(`plugins/doaj/articles/${action}`).apiUrl, {
		method: 'POST',
		body: {publicationIds: chosen.value},
	});
	await fetch();
	if (isSuccess.value) {
		// What is not good enough for DOAJ is not sent. The list says why.
		if (result.value.data.some(({status}) => status === 'submitted')) {
			notify(t('plugins.importexport.doaj.submit.success'), 'success');
		}
		chosen.value = [];
		await load();
	}
}
</script>
