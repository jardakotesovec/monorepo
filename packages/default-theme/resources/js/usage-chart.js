import {
	BarController,
	BarElement,
	CategoryScale,
	Chart,
	Filler,
	LinearScale,
	LineController,
	LineElement,
	PointElement,
	Tooltip,
} from 'chart.js';

Chart.register(
	BarController,
	BarElement,
	CategoryScale,
	Filler,
	LinearScale,
	LineController,
	LineElement,
	PointElement,
	Tooltip,
);

const COLOR = 'rgba(0, 122, 178, 0.6)';

const options = (type) => ({
	elements: {
		line: {
			borderColor: 'rgba(0,0,0,0.4)',
			borderWidth: 2,
			borderJoinStyle: 'round',
			backgroundColor: COLOR,
			tension: 0.5,
			fill: true,
		},
		bar: {backgroundColor: COLOR},
		point: {radius: 2, hoverRadius: 6, borderWidth: 2, hitRadius: 5},
	},
	scales: {
		x: {
			grid: {
				color: type === 'bar' ? 'transparent' : 'rgba(0,0,0,0.05)',
				drawTicks: false,
			},
			ticks: {maxTicksLimit: 13},
		},
		y: {grid: {color: 'rgba(0,0,0,0.05)', drawTicks: false}},
	},
});

/** The last twelve months. If there are more, a button shows all of them. */
for (const canvas of document.querySelectorAll('.usageStatsGraph')) {
	const {type, label, allTime, lastYear} = canvas.dataset;
	const months = JSON.parse(canvas.dataset.months);
	const downloads = JSON.parse(canvas.dataset.downloads);
	const chart = new Chart(canvas, {
		type,
		data: {
			labels: months.slice(-12),
			datasets: [{label, data: downloads.slice(-12)}],
		},
		options: options(type),
	});

	canvas.parentElement.querySelector('.usageStatsUnavailable').remove();

	if (months.length > 12) {
		const button = document.createElement('button');
		let showsAll = false;

		button.type = 'button';
		button.className = 'usageStatsToggle';
		button.textContent = allTime;
		button.addEventListener('click', () => {
			showsAll = !showsAll;
			chart.data.labels = showsAll ? months : months.slice(-12);
			chart.data.datasets[0].data = showsAll ? downloads : downloads.slice(-12);
			chart.update();
			button.textContent = showsAll ? lastYear : allTime;
		});
		canvas.after(button);
	}
}
