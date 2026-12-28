<template>
	<div class="flex items-start gap-6">
		<aside
			v-if="isOpen"
			:id="id"
			class="w-1/4 shrink-0"
			:aria-label="t('common.filter')"
		>
			<h2 class="mb-4 text-lg-bold text-heading">
				<Icon icon="Filter" class="h-4 w-4" :inline="true" />
				{{ t('common.filter') }}
			</h2>
			<section
				v-for="{param, heading, options} in filters"
				:key="param"
				class="mb-6"
			>
				<h3 class="mb-1 text-base-bold text-heading">{{ heading }}</h3>
				<FilterSearch
					v-if="options.length > 10"
					:name="param"
					:label="heading"
					:options="options"
					:value="getIds(param)"
					@change="(ids) => setFilters({[param]: ids})"
				/>
				<PkpFilter
					v-for="{value, label} in options.length > 10 ? [] : options"
					:key="value"
					:param="param"
					:value="value"
					:title="label"
					:is-filter-active="getIds(param).includes(value)"
					@add-filter="setFilters({[param]: [...getIds(param), value]})"
					@remove-filter="
						setFilters({[param]: getIds(param).filter((id) => id !== value)})
					"
				/>
			</section>
		</aside>
		<div class="min-w-0 flex-1"><slot /></div>
	</div>
</template>

<script setup>
import FilterSearch from '@/components/Filter/FilterSearch.vue';
import PkpFilter from '@/components/Filter/Filter.vue';
import Icon from '@/components/Icon/Icon.vue';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';

/** What the statistics are limited to, in a column beside them. A longer list of options is searched. */
defineProps({
	id: {type: String, required: true},
	isOpen: {type: Boolean, required: true},
	/** From useSubmissionFilters() */
	filters: {type: Array, required: true},
});

const {t} = useLocalize();
const {getIds, setFilters} = useRouteFilters();
</script>
