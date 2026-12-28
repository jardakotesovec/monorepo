<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\PasswordMessages;
use App\Invitations\OpenInvitation;
use App\Models\Site;
use App\Queries\RegistrationOffer;
use App\Rules\CountryCode;
use App\Rules\Username;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Accepts an invitation. Somebody without an account makes one with it. The key
 * comes in the header `Invitation-Key`, because addresses end up in logs.
 */
final class AnswerInvitationRequest extends ApiRequest
{
    use PasswordMessages;

    public function rules(): array
    {
        if (! $this->invitation()->needsAccount()) {
            return [];
        }

        $locales = Site::current()->locales();

        return [
            'username' => ['bail', 'required', 'string', new Username],
            'password' => ['required', 'string', Password::default()],
            'givenName' => ['required', Rule::array($locales)],
            "givenName.$locales[0]" => ['required'],
            'givenName.*' => ['nullable', 'string', 'max:255'],
            'familyName' => ['nullable', Rule::array($locales)],
            'familyName.*' => ['nullable', 'string', 'max:255'],
            'affiliation' => ['nullable', Rule::array($locales)],
            'affiliation.*' => ['nullable', 'string', 'max:255'],
            'country' => ['required', new CountryCode],
            'privacyConsent' => RegistrationOffer::hasPrivacyStatement($this->route('journal')) ? ['accepted'] : ['boolean'],
            'emailConsent' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [...$this->passwordMessages(), 'privacyConsent.accepted' => __('acceptInvitation.privacyStatement.validation')];
    }

    public function invitation(): OpenInvitation
    {
        return once(fn () => OpenInvitation::find(
            $this->route('journal'),
            (int) $this->route('invitation'),
            (string) $this->header('Invitation-Key'),
            // A visitor may be signed in, but does not have to be.
            Auth::guard('web')->user(),
        ));
    }

    /** @return array<string, mixed> attributes of the new account */
    public function account(): array
    {
        return collect(Arr::except($this->validated(), ['privacyConsent', 'emailConsent']))
            ->mapWithKeys(fn ($value, string $key) => [Str::snake($key) => $value])->all();
    }
}
