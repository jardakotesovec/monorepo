{{--
A place for plugins, see "Slots" in docs/refactor/plugins.md. What it is given goes to the plugins by name.

    <x-slot-for name="work.sidebar" :$publication />
--}}
@use('Pkp\Core\Website\Slots')
@use('Illuminate\Support\Str')
@props(['name'])
{{ app(Slots::class)->render($name, collect($attributes->getAttributes())->mapWithKeys(fn ($value, $key) => [Str::camel($key) => $value])->all()) }}
