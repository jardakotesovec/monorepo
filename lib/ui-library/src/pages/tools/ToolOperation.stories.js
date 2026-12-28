import {getOfficeHandlers, officeMock} from '@/mockFactories/officeMock';
import ToolOperation from './ToolOperation.vue';

const {tool} = officeMock;

export default {
	title: 'Pages/Tools/ToolOperation',
	component: ToolOperation,
	args: {tool, operation: tool.operations[0]},
	parameters: {msw: {handlers: getOfficeHandlers('toolChoices')}},
};

export const Export = {};

export const Import = {
	args: {
		operation: {
			name: 'import',
			type: 'import',
			title: 'Import',
			description: 'Reads a file with articles.',
			accepts: ['xml'],
			selects: null,
			options: [],
			values: {},
		},
	},
};
