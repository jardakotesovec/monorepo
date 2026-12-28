import {http, HttpResponse} from 'msw';
import {userEvent, within} from 'storybook/test';
import PkpButton from '@/components/Button/Button.vue';
import {useFetch} from '@/composables/useFetch';

let isConfirmed = false;

/** Whatever useFetch() sends: if the API wants the password once more, the dialog opens by itself. */
export default {
	title: 'Components/PasswordConfirmation',
	parameters: {
		msw: {
			handlers: [
				http.get('*/secret', () =>
					isConfirmed
						? HttpResponse.json({data: 'Confirmed'})
						: HttpResponse.json({code: 'password_needed'}, {status: 423}),
				),
				http.post('*/passwordConfirmation', () => {
					isConfirmed = true;
					return new HttpResponse(null, {status: 204});
				}),
			],
		},
	},
};

export const Default = {
	render: () => ({
		components: {PkpButton},
		setup() {
			isConfirmed = false;
			return useFetch('https://mock/secret');
		},
		template: `
			<PkpButton @click="fetch()">Load</PkpButton>
			<p v-if="data">{{ data.data }}</p>
		`,
	}),
	play: async ({canvasElement}) => {
		const canvas = within(canvasElement);
		await userEvent.click(await canvas.findByText('Load'));
	},
};
