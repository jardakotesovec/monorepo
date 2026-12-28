import {delay, http, HttpResponse} from 'msw';
import articleComponentGenres from '@/mocks/articleComponentGenres';
import {localize} from '@/utils/i18n';
import FileMediaUploader from './FileMediaUploader.vue';

const genreOptions = articleComponentGenres
	.filter((genre) => genre.isDependent)
	.map((genre) => ({
		value: genre.id,
		label: localize(genre.name),
		supportsFileVariants: genre.supportsFileVariants,
	}));

export default {
	title: 'Components/FileMediaUploader',
	component: FileMediaUploader,
	argTypes: {onUploaded: {action: 'uploaded'}},
	args: {id: 'fileMediaUploader', genreOptions},
	parameters: {
		msw: {
			handlers: [
				http.post('*/api/v2/uploads', async ({request}) => {
					await delay(1500);
					const file = (await request.formData()).get('file');
					return HttpResponse.json(
						{data: {id: 1, name: file?.name, mimeType: file?.type}},
						{status: 201},
					);
				}),
			],
		},
	},
};

export const Default = {};
