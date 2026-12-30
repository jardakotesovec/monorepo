<template>
	<ListPanel :items="store.items" :is-sidebar-visible="true">
		<template #header>
			<PkpHeader>
				<h2>{{ title }}</h2>
				<Spinner v-if="store.isLoading" />
				<template #actions>
					<Search
						:search-phrase="store.searchPhrase"
						@search-phrase-changed="store.setSearchPhrase"
					/>
					<Dropdown
						:label="t('manager.dois.actions.bulkActions')"
						class="doiManager__bulkActions"
					>
						<div class="pkpDropdown__section">
							<ul>
								<li>
									<button
										class="pkpDropdown__action"
										@click="store.selectAll(!store.isAllSelected)"
									>
										{{
											store.isAllSelected
												? t('common.selectNone')
												: t('common.selectAll')
										}}
									</button>
								</li>
								<li>
									<button
										class="pkpDropdown__action"
										@click="store.expandAll(!store.isAllExpanded)"
									>
										{{
											store.isAllExpanded
												? t('list.collapseAll')
												: t('list.expandAll')
										}}
									</button>
								</li>
							</ul>
						</div>
						<div class="pkpDropdown__section">
							<p class="px-2 py-1 text-base-normal">
								{{
									t('manager.dois.actions.description', {
										count: store.selectedIds.length,
									})
								}}
							</p>
							<ul>
								<li v-for="{name, label} in store.bulkActions" :key="name">
									<button
										class="pkpDropdown__action disabled:cursor-not-allowed disabled:!text-disabled"
										:disabled="!store.selectedIds.length"
										@click="store[name](store.selectedIds)"
									>
										{{ label }}
									</button>
								</li>
							</ul>
						</div>
					</Dropdown>
					<PkpButton
						v-if="settings.can.deposit"
						is-primary
						@click="store.depositAll"
					>
						{{ t('manager.dois.actions.deposit.all') }}
					</PkpButton>
				</template>
			</PkpHeader>
		</template>

		<template #sidebar>
			<PkpHeader :is-one-line="false">
				<h3>
					<Icon icon="Filter" class="h-4 w-4" :inline="true" />
					{{ t('common.filter') }}
				</h3>
				<template #actions>
					<button
						type="button"
						class="text-primary hover:text-hover"
						@click="store.openStatusesModal"
					>
						<Icon icon="Help" class="h-5 w-5" />
						<span class="sr-only">
							{{ t('manager.dois.help.statuses.title') }}
						</span>
					</button>
				</template>
			</PkpHeader>
			<div
				v-for="{heading, filters} in store.filters"
				:key="heading"
				class="listPanel__block"
			>
				<PkpHeader>
					<h4>{{ heading }}</h4>
				</PkpHeader>
				<PkpFilter
					v-for="{value, title: label} in filters"
					:key="value"
					param="filter"
					:value="value"
					:title="label"
					:is-filter-active="store.activeFilter === value"
					@add-filter="store.setFilter(value)"
					@remove-filter="store.setFilter(null)"
				/>
			</div>
			<div
				v-for="{param, heading, options} in store.furtherFilters"
				:key="param"
				class="listPanel__block"
			>
				<FilterSearch
					:name="param"
					:label="heading"
					:options="options"
					:value="store.furtherQuery[param]"
					@change="(ids) => store.setFurtherFilter(param, ids)"
				/>
			</div>
		</template>

		<template #itemsEmpty>
			{{ store.isLoading ? t('common.loading') : t('common.noItemsFound') }}
		</template>

		<template #item="{item}">
			<DoiItem
				:key="item.id"
				v-model:selected-ids="store.selectedIds"
				v-model:expanded-ids="store.expandedIds"
				:item="item"
				:settings="settings"
				@deposit="store.doisDeposit([item.id])"
				@saved="store.reload"
			/>
		</template>

		<template v-if="store.pagination.pageCount > 1" #footer>
			<Pagination
				:current-page="store.pagination.currentPage"
				:is-loading="store.isLoading"
				:last-page="store.pagination.pageCount"
				@set-page="store.setCurrentPage"
			/>
		</template>
	</ListPanel>
</template>

<script setup>
import PkpButton from '@/components/Button/Button.vue';
import Dropdown from '@/components/Dropdown/Dropdown.vue';
import FilterSearch from '@/components/Filter/FilterSearch.vue';
import PkpFilter from '@/components/Filter/Filter.vue';
import PkpHeader from '@/components/Header/Header.vue';
import Icon from '@/components/Icon/Icon.vue';
import ListPanel from '@/components/ListPanel/ListPanel.vue';
import Pagination from '@/components/Pagination/Pagination.vue';
import Search from '@/components/Search/Search.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';
import DoiItem from './DoiItem.vue';
import {useDoiManagerStore} from './doiManagerStore.js';

const props = defineProps({
	/** What the list is about: `submissions`, or the path of another list in `app.doiTypes` */
	of: {type: String, required: true},
	title: {type: String, required: true},
	/** What the API calls the ids of those that were chosen */
	idsParam: {type: String, default: 'submissionIds'},
	/** From the API, `dois` */
	settings: {type: Object, required: true},
});

const {t} = useLocalize();
const store = useDoiManagerStore(props, props.of);
</script>

<style lang="less">
.doiManager__bulkActions .pkpDropdown__content {
	inset-inline: auto 0;
}
</style>
