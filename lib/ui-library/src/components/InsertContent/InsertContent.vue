<template>
	<div class="insertContent">
		<Search
			:search-label="t('common.insertContentSearch')"
			:search-phrase="searchPhrase"
			@search-phrase-changed="(newVal) => (searchPhrase = newVal)"
		/>
		<ol class="insertContent__items" :aria-label="t('common.content')">
			<li
				v-for="item in shownItems"
				:id="`insert-content-${item.key}`"
				:key="item.key"
				class="insertContent__item"
			>
				<div class="insertContent__item__header">
					<div class="insertContent__item__value">
						{{ stripHtml(item.value) }}
					</div>
					<PkpButton
						class="insertContent__item__button"
						:aria-describedby="`insert-content-${item.key}`"
						@click="emit('insert', item.value)"
					>
						{{ t('common.insert') }}
					</PkpButton>
				</div>
				<div class="insertContent__item__description">
					{{ item.description }}
				</div>
			</li>
		</ol>
	</div>
</template>

<script setup>
import {computed, ref} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import Search from '@/components/Search/Search.vue';
import {useLocalize} from '@/composables/useLocalize';
import {stripHtml} from '@/utils/html';

/** Texts to choose from, to insert one of them into a rich text */
const props = defineProps({
	/** `[{key: 'journalName', value: 'Journal of Public Knowledge', description: 'The name of the journal'}]` */
	items: {type: Array, default: () => []},
});
const emit = defineEmits([
	/** With the value of the chosen item */
	'insert',
]);
const {t} = useLocalize();

const searchPhrase = ref('');

const shownItems = computed(() => {
	const phrase = searchPhrase.value.toLowerCase();
	return (
		props.items
			// What has no value, e.g. an address the journal never entered, has nothing to insert.
			.filter(({value}) => value)
			.filter(({key, value, description}) =>
				[key, stripHtml(value), description].some((text) =>
					String(text ?? '')
						.toLowerCase()
						.includes(phrase),
				),
			)
	);
});
</script>

<style lang="less">
@import '../../styles/_import';

.insertContent__items {
	margin: 1rem 0 0;
	padding: 0;
	list-style: none;
}

.insertContent__item {
	padding: 0.5rem;
	border: @bg-border-light;
	border-radius: @radius;

	+ .insertContent__item {
		margin-top: 0.25rem;
	}
}

.insertContent__item__header {
	display: flex;
	align-items: center;
}

.insertContent__item__value {
	font-weight: @bold;
	padding-inline-end: 1rem;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.insertContent__item__button {
	margin-inline-start: auto;
	flex-shrink: 0;
}
</style>
