<template>
	<div v-if="themeSettingsStore.isReady" class="flex flex-col gap-8">
		<BuiltForm
			id="theme"
			:build="themeSettingsStore.buildChooser"
			class="border border-light"
			@success="themeSettingsStore.onChosen"
		/>
		<PluginSettings
			:key="themeSettingsStore.activeTheme.name"
			:plugin="themeSettingsStore.activeTheme"
		/>
	</div>
	<Spinner v-else />
</template>

<script setup>
import BuiltForm from '@/components/Form/BuiltForm.vue';
import Spinner from '@/components/Spinner/Spinner.vue';
import PluginSettings from '@/managers/PluginManager/PluginSettings.vue';
import {useThemeSettingsStore} from './themeSettingsStore.js';

/** How the website of the context, or of the site, looks: the theme, and the options of the one in use. */
const themeSettingsStore = useThemeSettingsStore();
</script>
