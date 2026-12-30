<div class="g-recaptcha" data-sitekey="{{ $siteKey }}"></div>
<script src="https://www.recaptcha.net/recaptcha/api.js?hl={{ Pkp\Core\Localization\Languages::toBcp47(app()->getLocale()) }}" async defer></script>
{{-- With scripts Google makes a field with this id. --}}
<noscript><p id="g-recaptcha-response">{{ __('common.captcha.needsScript') }}</p></noscript>
