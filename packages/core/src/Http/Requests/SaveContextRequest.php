<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** What an administrator says about a context. Its managers do the rest, see UpdateContextSettingsRequest. */
final class SaveContextRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isEnabled' => 'enabled', 'locales' => 'supported_locales'];

    private const array FIELDS = ['name', 'acronym', 'abbreviation', 'description', 'country', 'contact_name', 'contact_email'];

    /** The first part of an address that belongs to no context. */
    private const array RESERVED_PATHS = ['0', 'index', 'api', 'up', 'build', 'public'];

    public function rules(): array
    {
        $context = $this->route('context');
        $siteLocales = Site::current()->locales();

        return [
            ...$this->fieldRules(Context::class, $context?->formLocales() ?? $this->locales($siteLocales), self::FIELDS),
            'path' => [
                'bail', $context ? 'filled' : 'required', 'string', 'max:32', $this->isPath(...),
                Rule::unique(Context::class)->ignore($context),
            ],
            'isEnabled' => ['boolean'],
            ...$context === null ? [
                'primaryLocale' => ['string', Rule::in($this->input('locales', $siteLocales))],
                'locales' => ['array', 'list', 'min:1'],
                'locales.*' => ['string', Rule::in($siteLocales)],
            ] : [],
        ];
    }

    public function messages(): array
    {
        return [
            'path.unique' => __('admin.contexts.form.pathExists'),
            'primaryLocale.in' => __('admin.contexts.form.primaryLocaleNotSupported'),
        ];
    }

    /**
     * The main language of the new context comes first.
     *
     * @param  list<string>  $siteLocales
     * @return list<string>
     */
    private function locales(array $siteLocales): array
    {
        $primary = $this->input('primaryLocale');

        return in_array($primary, $siteLocales, true) ? array_values(array_unique([$primary, ...$siteLocales])) : $siteLocales;
    }

    private function isPath(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('/^[a-zA-Z0-9]+([\-_][a-zA-Z0-9]+)*$/D', (string) $value)) {
            $fail('admin.contexts.form.pathAlphaNumeric')->translate();
        } elseif ($value !== $this->route('context')?->path && $this->isReserved(strtolower((string) $value))) {
            $fail('admin.contexts.form.pathExists')->translate();
        }
    }

    /** The web server answers for what is in the public directory before the application is asked. */
    private function isReserved(string $path): bool
    {
        return in_array($path, self::RESERVED_PATHS, true) || file_exists(public_path($path));
    }
}
