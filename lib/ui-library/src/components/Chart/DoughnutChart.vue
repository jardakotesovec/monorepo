<template>
	<div class="chartjs-render-monitor" aria-hidden="true">
		<Doughnut :data="chartData" :options="options" />
	</div>
</template>

<script setup>
import {computed} from 'vue';
import {ArcElement, Chart, Legend, Tooltip} from 'chart.js';
import {Doughnut} from 'vue-chartjs';

Chart.register(Tooltip, Legend, ArcElement);

const props = defineProps({
	/** `{labels, datasets}`, see [Chart.js](https://www.chartjs.org/docs/latest/charts/doughnut.html) */
	chartData: {type: Object, required: true},
	/** More [options](https://www.chartjs.org/docs/latest/configuration/) of Chart.js, which win over those from here */
	chartOptions: {type: Object, default: () => ({})},
});

const options = computed(() => ({
	responsive: true,
	maintainAspectRatio: false,
	cutout: '80%',
	layout: {padding: 32},
	plugins: {legend: {display: false}},
	elements: {arc: {borderWidth: 0}},
	...props.chartOptions,
}));
</script>

<style lang="less" scoped>
@import '../../styles/_import';

.chartjs-render-monitor {
	background: @bg-anchor;
	height: 400px;
}
</style>
