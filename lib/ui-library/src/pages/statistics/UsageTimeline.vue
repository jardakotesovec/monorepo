<template>
	<section class="usageTimeline" :aria-labelledby="`${uid}-title`">
		<h2 :id="`${uid}-title`" class="sr-only">{{ title }}</h2>
		<div class="usageTimeline__header">
			<div v-if="types.length" class="usageTimeline__selector">
				<PkpButton
					v-for="{value, label} in types"
					:key="value"
					:aria-pressed="value === type"
					:aria-describedby="`${uid}-title`"
					@click="setFilters({type: value})"
				>
					{{ label }}
				</PkpButton>
			</div>
			<div class="usageTimeline__selector ms-auto">
				<PkpButton
					v-for="{value, label} in intervals"
					:key="value"
					:aria-pressed="value === period.interval"
					:aria-describedby="`${uid}-title`"
					:is-disabled="!period.intervals.includes(value)"
					@click="period.setInterval(value)"
				>
					{{ label }}
				</PkpButton>
			</div>
		</div>
		<div class="sr-only">
			<table>
				<caption>{{ caption }}</caption>
				<thead>
					<tr>
						<th scope="col">{{ t('common.date') }}</th>
						<th scope="col">{{ valueLabel }}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="{date, label, value} in points" :key="date">
						<th scope="row">{{ label }}</th>
						<td>{{ value }}</td>
					</tr>
				</tbody>
			</table>
		</div>
		<LineChart :chart-data="chartData" :chart-options="chartOptions" />
		<div v-if="isLoading" class="usageTimeline__cover"><Spinner /></div>
	</section>
</template>

<script setup>
import {computed, useId, watch} from 'vue';
import PkpButton from '@/components/Button/Button.vue';
import LineChart from '@/components/Chart/LineChart.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import {useDate} from '@/composables/useDate';
import {useFetch} from '@/composables/useFetch';
import {useLocalize} from '@/composables/useLocalize';
import {useRouteFilters} from '@/composables/useRouteFilters';
import {useUrl} from '@/composables/useUrl';
import {getTimelineLabel} from './statisticsPeriod.js';

/** How often something was opened, by day or by month. */
const props = defineProps({
	/** In the API, e.g. `statistics/publications/timeline` */
	path: {type: String, required: true},
	/** Dates and filters for the API */
	query: {type: Object, required: true},
	/** From useStatisticsPeriod() */
	period: {type: Object, required: true},
	/** What is counted: `[{value, label}]`. The chosen one is `type` in the address. */
	types: {type: Array, default: () => []},
	type: {type: String, default: null},
	title: {type: String, required: true},
	/** What the numbers are, for screen readers: of the table and of its column */
	caption: {type: String, required: true},
	valueLabel: {type: String, required: true},
});

const emit = defineEmits([
	/** With `meta` of the answer: the days and the `total` */
	'loaded',
]);

const {t} = useLocalize();
const {getDateCurrentLocale} = useDate();
const {setFilters} = useRouteFilters();
const uid = useId();

const intervals = [
	{value: 'day', label: t('stats.daily')},
	{value: 'month', label: t('stats.monthly')},
];

const {data, isLoading, fetch} = useFetch(useUrl(props.path).apiUrl, {
	query: computed(() => ({
		...props.query,
		interval: props.period.interval,
		...(props.type && {type: props.type}),
	})),
});
watch(
	() => JSON.stringify([props.query, props.type, props.period.interval]),
	async () => {
		await fetch();
		if (data.value) {
			emit('loaded', data.value.meta);
		}
	},
	{immediate: true},
);

const points = computed(() =>
	(data.value?.data ?? []).map(({date, value}) => ({
		date,
		value,
		label: getTimelineLabel(date, getDateCurrentLocale()),
	})),
);
const chartData = computed(() => ({
	labels: points.value.map(({label}) => label),
	datasets: [
		{
			label: props.valueLabel,
			data: points.value.map(({value}) => value),
			borderWidth: 2,
			pointRadius: points.value.length > 60 ? 0 : 3,
			pointHitRadius: 10,
		},
	],
}));
const chartOptions = {
	interaction: {mode: 'index', intersect: false},
};
</script>

<style lang="less">
@import '../../styles/_import';

.usageTimeline {
	position: relative;
	margin-bottom: 1rem;
	background: @bg-anchor;
	color: #fff;
	border-radius: @radius;

	.chartjs-render-monitor {
		border-radius: @radius;
	}
}

.usageTimeline__header {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
	align-items: center;
	padding: 1rem;
}

.usageTimeline__selector {
	display: flex;

	.pkpButton {
		position: relative;
		background: transparent;
		border: 1px solid #437b96;
		font-size: @font-tiny;
		line-height: 2em;
		color: #fff;

		&:before {
			content: '';
			display: inline-block;
			width: 0.75em;
			height: 0.75em;
			margin-inline-end: 0.25em;
			border: 1px solid #fff;
			border-radius: 50%;
		}

		&:first-child {
			margin-inline-end: -1px;
			border-start-end-radius: 0;
			border-end-end-radius: 0;
		}

		&:last-child {
			border-start-start-radius: 0;
			border-end-start-radius: 0;
		}

		&:hover,
		&:focus {
			color: #fff;
			border-color: #fff;
			z-index: 1;
		}

		&[aria-pressed='true'] {
			background: @primary;

			&:before {
				background: #fff;
				box-shadow: inset 0 0 0 1px @primary;
			}
		}

		&[disabled] {
			background: transparent;
			opacity: 0.5;
		}
	}
}

.usageTimeline__cover {
	position: absolute;
	inset: 0;
	display: flex;
	align-items: center;
	justify-content: center;
	background: rgba(0, 0, 0, 0.5);
	border-radius: @radius;
}
</style>
