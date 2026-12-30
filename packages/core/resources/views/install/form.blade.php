@use('Pkp\Core\Installation\InstallCode')
@use('Pkp\Core\Installation\Setup')
@php($software = __('common.software'))
<x-layout.bare :title="__('installer.title', ['software' => $software])">
    <div class="system-header">
        <h1 class="system-title">{{ __('installer.title', ['software' => $software]) }}</h1>
    </div>
    <x-form-errors with-links />

    <x-system.form :action="route('install.store')">
        <x-system.fieldset :legend="__('installer.access')">
            <x-system.input name="code" :label="$labels['code']" :value="$entered['code'] ?? null" autocomplete="off" :hint="__('installer.codeHint', ['file' => InstallCode::FILE])" />
        </x-system.fieldset>

        @unless ($isConfigured)
            <x-system.fieldset :legend="__('installer.site')">
                <x-system.input name="url" type="url" :label="$labels['url']" :value="$entered['url'] ?? url('/')" />
                <x-system.select name="timezone" :label="$labels['timezone']" :options="$timezones" :value="$entered['timezone'] ?? 'UTC'" />
                <x-system.input name="files_dir" :label="$labels['files_dir']" :value="$entered['files_dir'] ?? null" :required="false" :hint="__('installer.filesDirHint')" />
            </x-system.fieldset>

            <x-system.fieldset :legend="__('installer.databaseSettings')">
                <x-system.select name="db_connection" :label="$labels['db_connection']" :options="Setup::DATABASES" :value="$entered['db_connection'] ?? null" />
                <x-system.input name="db_host" :label="$labels['db_host']" :value="$entered['db_host'] ?? '127.0.0.1'" />
                <x-system.input name="db_port" :label="$labels['db_port']" :value="$entered['db_port'] ?? null" :required="false" inputmode="numeric" :hint="__('installer.databasePortHint')" />
                <x-system.input name="db_database" :label="$labels['db_database']" :value="$entered['db_database'] ?? null" />
                <x-system.input name="db_username" :label="$labels['db_username']" :value="$entered['db_username'] ?? null" autocomplete="off" />
                <x-system.input name="db_password" type="password" :label="$labels['db_password']" :required="false" autocomplete="off" />
            </x-system.fieldset>
        @endunless

        <x-system.fieldset :legend="__('installer.localeSettings')">
            <x-system.select name="locale" :label="$labels['locale']" :options="$languages" :value="$entered['locale'] ?? app()->getLocale()" />
            <p>{{ __('installer.localeHint') }}</p>
        </x-system.fieldset>

        <x-system.fieldset :legend="__('installer.administratorAccount')">
            <p>{{ __('installer.administratorAccountInstructions') }}</p>
            <x-system.input name="username" :label="$labels['username']" :value="$entered['username'] ?? 'admin'" maxlength="32" autocomplete="username" />
            <x-system.input name="email" type="email" :label="$labels['email']" :value="$entered['email'] ?? null" autocomplete="email" />
            <x-system.input name="password" type="password" :label="$labels['password']" minlength="8" autocomplete="new-password" />
            <x-system.input name="password_confirmation" type="password" :label="__('user.repeatPassword')" minlength="8" autocomplete="new-password" />
        </x-system.fieldset>

        <x-system.buttons>
            <x-system.button>{{ __('installer.install') }}</x-system.button>
        </x-system.buttons>
    </x-system.form>
</x-layout.bare>
