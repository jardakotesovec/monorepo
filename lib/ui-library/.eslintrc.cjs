/* eslint-env node */
require('@rushstack/eslint-patch/modern-module-resolution');

module.exports = {
	root: true,
	env: {
		node: true,
	},
	extends: [
		'plugin:vue/vue3-recommended',
		'eslint:recommended',
		'@vue/eslint-config-prettier/skip-formatting',
		'plugin:storybook/recommended',
	],
	globals: {
		pkp: 'readonly',
	},
	parserOptions: {
		ecmaVersion: 'latest',
	},
	overrides: [
		{files: ['**/richText/langs/*.js'], globals: {tinymce: 'readonly'}},
	],
	rules: {
		'vue/multi-word-component-names': 'off',
		'vue/no-undef-properties': 'error',
		'no-unused-vars': [
			'error',
			{
				args: 'none',
			},
		],
		'vue/component-name-in-template-casing': [
			'error',
			'PascalCase',
			{
				registeredComponentsOnly: true,
				ignores: [],
			},
		],
		'vue/no-undef-components': [
			'error',
			{
				ignorePatterns: ['.*-.*'],
			},
		],
	},
};
