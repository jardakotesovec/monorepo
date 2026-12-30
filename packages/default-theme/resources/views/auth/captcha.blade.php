@php($widget = app(Pkp\Core\Captcha\Captchas::class)->for($form)?->widget())
@if ($widget)
    <fieldset class="{{ config('pkp.captcha.driver') }}_wrapper">
        <div class="fields">{{ $widget }}</div>
    </fieldset>
@endif
