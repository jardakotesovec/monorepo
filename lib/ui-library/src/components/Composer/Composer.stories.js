import {ref} from 'vue';
import {
	getEditingHandlers,
	letter,
	submission,
} from '@/mockFactories/editingMock';
import Composer from './Composer.vue';
import {createMessage} from './message.js';

export default {
	title: 'Components/Composer',
	component: Composer,
	args: {
		letter,
		recipients: letter.recipients,
		canSearchTemplates: true,
		attachmentSources: [
			{type: 'upload'},
			{type: 'submissionFile', props: {submissionId: submission.id}},
			{type: 'libraryFile', props: {submissionId: submission.id}},
		],
	},
	parameters: {msw: {handlers: getEditingHandlers()}},
	render: (args) => ({
		components: {Composer},
		setup() {
			const ids = args.recipients.map(({id}) => id);
			return {args, message: ref(createMessage(args.letter, ids, ['en']))};
		},
		template: `
			<Composer v-model:message="message" v-bind="args">
				<template #description><p>{{ args.letter.hint }}</p></template>
			</Composer>
		`,
	}),
};

export const Default = {};

export const WithErrors = {
	args: {
		errors: {
			subject: ['This field is required.'],
			body: ['This field is required.'],
		},
	},
};

export const SeveralRecipients = {
	args: {
		canChangeRecipients: true,
		recipients: [...letter.recipients, {id: 7, name: 'Paul Hudson'}],
	},
};
