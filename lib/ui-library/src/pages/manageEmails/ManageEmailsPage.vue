<template>
	<h1 class="app__pageHeading">{{ t('manager.manageEmails') }}</h1>
	<ListPanel
		class="bg-secondary"
		:items="manageEmailsStore.shownEmails"
		:is-sidebar-visible="true"
		:empty-label="
			manageEmailsStore.isLoading
				? t('common.loading')
				: t('common.noItemsFound')
		"
	>
		<template #header>
			<PkpHeader>
				<h2>{{ t('manager.publication.emails') }}</h2>
				<Spinner v-if="manageEmailsStore.isLoading" />
				<template #actions>
					<Search
						:search-label="t('manager.mailables.search')"
						:search-phrase="manageEmailsStore.searchPhrase"
						@search-phrase-changed="manageEmailsStore.setSearchPhrase"
					/>
					<PkpButton is-warnable @click="manageEmailsStore.templatesResetAll()">
						{{ t('manager.emails.resetAll') }}
					</PkpButton>
				</template>
			</PkpHeader>
		</template>
		<template #item-title="{item}">{{ item.name }}</template>
		<template #item-subtitle="{item}">{{ item.description }}</template>
		<template #item-actions="{item}">
			<PkpButton
				v-for="action in manageEmailsStore.getEmailActions(item)"
				:key="action.name"
				:is-warnable="action.isWarnable"
				:aria-label="`${action.label}: ${item.name}`"
				@click="manageEmailsStore[action.name](item)"
			>
				{{ action.label }}
			</PkpButton>
		</template>
		<template #sidebar>
			<PkpHeader>
				<h3>
					<Icon icon="Filter" class="h-4 w-4" :inline="true" />
					{{ t('common.filter') }}
				</h3>
			</PkpHeader>
			<div
				v-for="{param, title, options} in manageEmailsStore.filters"
				:key="param"
				class="listPanel__block"
			>
				<PkpHeader v-if="title">
					<h4>{{ title }}</h4>
				</PkpHeader>
				<PkpFilter
					v-for="{value, label} in options"
					:key="value"
					:param="param"
					:title="label"
					:value="value"
					:is-filter-active="manageEmailsStore.isFilterActive(param, value)"
					@add-filter="manageEmailsStore.toggleFilter"
					@remove-filter="manageEmailsStore.toggleFilter"
				/>
			</div>
		</template>
	</ListPanel>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import PkpFilter from '@/components/Filter/Filter.vue';
import PkpHeader from '@/components/Header/Header.vue';
import Icon from '@/components/Icon/Icon.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import Search from '@/components/Search/Search.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useManageEmailsStore} from './manageEmailsStore.js';

const {t} = useLocalize();
const manageEmailsStore = useManageEmailsStore();
</script>
