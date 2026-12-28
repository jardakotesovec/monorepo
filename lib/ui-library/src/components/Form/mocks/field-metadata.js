export default {
	name: 'metadata',
	component: 'field-metadata-setting',
	label: 'Keywords',
	description:
		'Keywords are typically one- to three-word phrases that are used to indicate the main topics of a submission.',
	value: 'off',
	options: [
		{
			value: 'enabled',
			label: 'Enable keyword metadata',
		},
	],
	submissionOptions: [
		{
			value: 'enabled',
			label: 'Do not request keywords from the author during submission.',
		},
		{
			value: 'requested',
			label: 'Ask the author to suggest keywords during submission.',
		},
		{
			value: 'required',
			label:
				'Require the author to suggest keywords before accepting their submission.',
		},
	],
};
