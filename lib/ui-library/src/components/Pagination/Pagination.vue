<template>
	<nav class="pkpPagination" :aria-label="t('common.pagination.label')">
		<ul>
			<li>
				<PkpButton
					:disabled="currentPage <= 1"
					:aria-label="
						t('common.pagination.goToPage', {
							page: t('common.pagination.previous'),
						})
					"
					:is-link="true"
					@click="emit('set-page', currentPage - 1)"
				>
					{{ t('common.pagination.previous') }}
				</PkpButton>
			</li>
			<li v-for="(page, index) in pages" :key="index">
				<span
					v-if="page === null"
					class="pkpPagination__separator"
					aria-hidden="true"
				>
					···
				</span>
				<Spinner
					v-else-if="isLoading && page === currentPage"
					class="pkpPagination__loading"
				/>
				<PkpButton
					v-else
					:aria-label="getPageLabel(page)"
					:aria-current="page === currentPage"
					class="pkpPagination__page"
					:is-link="true"
					@click="emit('set-page', page)"
				>
					{{ page }}
				</PkpButton>
			</li>
			<li>
				<PkpButton
					:disabled="currentPage >= lastPage"
					:aria-label="
						t('common.pagination.goToPage', {
							page: t('common.pagination.next'),
						})
					"
					:is-link="true"
					@click="emit('set-page', currentPage + 1)"
				>
					{{ t('common.pagination.next') }}
				</PkpButton>
			</li>
		</ul>
	</nav>
</template>

<script setup>
import {computed} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useLocalize} from '@/composables/useLocalize';

const props = defineProps({
	currentPage: {type: Number, required: true},
	lastPage: {type: Number, required: true},
	/** The current page is on its way. */
	isLoading: Boolean,
	/** How many pages are shown on each side of the current one */
	showAdjacentPages: {type: Number, default: 1},
});
const emit = defineEmits([
	/** With the number of the page */
	'set-page',
]);
const {t} = useLocalize();

/** The first and the last page, and those around the current one. `null` stands for some that are left out. */
const pages = computed(() => {
	const {currentPage, lastPage, showAdjacentPages} = props;
	let from = Math.max(currentPage - showAdjacentPages, 1);
	let to = Math.min(currentPage + showAdjacentPages, lastPage);
	// At the start and at the end there are not fewer.
	const missing = Math.max(showAdjacentPages - (to - from), 0);
	if (from === 1) {
		to = Math.min(to + missing, lastPage);
	} else if (to === lastPage) {
		from = Math.max(from - missing, 1);
	}

	return [
		...(from > 1 ? [1] : []),
		...(from > 2 ? [null] : []),
		...Array.from({length: to - from + 1}, (_, index) => from + index),
		...(to < lastPage - 1 ? [null] : []),
		...(to < lastPage ? [lastPage] : []),
	];
});

const getPageLabel = (page) =>
	t('common.pagination.goToPage', {
		page: t('common.pageNumber', {pageNumber: page}),
	});
</script>

<style lang="less">
@import '../../styles/_import';

.pkpPagination {
	display: flex;
	justify-content: flex-start;
	font-size: @font-tiny;
	line-height: 1.5em;
	text-align: center;

	ul {
		display: flex;
		align-items: center;
		margin: 0;
		padding: 0;
		list-style: none;
	}

	.pkpButton {
		padding-inline-start: 0.75rem;
		padding-inline-end: 0.75rem;
	}

	.pkpPagination__page {
		padding-inline-start: 0.5rem;
		padding-inline-end: 0.5rem;
		text-decoration: none;
		color: @text;
		font-weight: @normal;

		&[aria-current='true'] {
			font-weight: @bold;
		}
	}
}

.pkpPagination__separator {
	font-size: @font-tiny;
	color: @text-light;
	letter-spacing: 2px;
}

.pkpPagination__loading {
	display: inline-block;
	width: 34px;
}

/**
 * Pagination components inside of a ListPanel footer
 */
.listPanel__footer .pkpPagination {
	justify-content: flex-end;
}
</style>
