import DateRange from './DateRange.vue';
import {ref} from 'vue';

export default {
	title: 'Components/DateRange',
	component: DateRange,
};

export const Default = {
	render: (args) => ({
		components: {DateRange},
		setup() {
			const startDate = ref('2018-10-18');
			const endDate = ref('2019-01-18');

			function setRange(start, end) {
				startDate.value = start;
				endDate.value = end;
			}
			return {endDate, startDate, setRange, args};
		},
		template: `
			<DateRange
				v-bind="args"
				:end-date="endDate"
				:start-date="startDate"
				@set-range="setRange"
			/>
		`,
	}),
	args: {
		startDateMin: '2001-01-01',
		endDateMax: '2019-01-18',
		options: [
			{
				startDate: '2018-12-20',
				endDate: '2019-01-18',
				label: 'Last 30 days',
			},
			{
				startDate: '2018-10-21',
				endDate: '2019-01-18',
				label: 'Last 90 days',
			},
			{startDate: '', endDate: '', label: 'All dates'},
		],
	},
	parameters: {docs: {story: {height: '400px'}}},
};
