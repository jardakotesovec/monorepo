<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\User;

/** A subscription as the managers of the journal enter it. The type says whether it is for a reader or an institution. */
final class SaveSubscriptionRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['startDate' => 'date_start', 'endDate' => 'date_end'];

    /** What a subscription can be from now, in both directions. */
    private const int YEARS = 10;

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'typeId' => [$required, 'integer', Rule::exists(SubscriptionType::class, 'type_id')->where('journal_id', $this->journal()->id)],
            'userId' => [$required, 'integer', $this->isUserOfJournal(...)],
            'status' => [$required, $this->enumRule(SubscriptionStatus::class)],
            'startDate' => ['nullable', 'date_format:Y-m-d', $this->isNearby(...)],
            'endDate' => ['nullable', 'date_format:Y-m-d', $this->isNearby(...)],
            'membership' => ['nullable', 'string', 'max:40'],
            'referenceNumber' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'institutionId' => ['integer', $this->isInstitutionOfJournal(...)],
            'mailingAddress' => ['nullable', 'string', 'max:255'],
            'domain' => SubscriberRules::domain(),
            'notify' => ['boolean'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ($this->problems() as $attribute => $message) {
                $validator->errors()->add($attribute, $message);
            }
        }];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        $changes = collect(parent::changes())->except('notify')->all();

        if (isset($changes['status'])) {
            $changes['status'] = $this->enumCase(SubscriptionStatus::class, $changes['status']);
        }

        return $changes;
    }

    /** @return array<string, string> messages by attribute */
    private function problems(): array
    {
        $type = SubscriptionType::findOrFail($this->result('typeId'));
        $current = $this->subscription();
        $problems = [];

        if ($current !== null && $current->loadMissing('type')->type->institutional !== $type->institutional) {
            return ['typeId' => __('manager.subscriptions.form.typeIdValid')];
        }

        if ($type->neverExpires()) {
            $problems = [
                'startDate' => $this->filled('startDate') ? __('manager.subscriptions.form.dateStartEmpty') : null,
                'endDate' => $this->filled('endDate') ? __('manager.subscriptions.form.dateEndEmpty') : null,
            ];
        } else {
            $problems = [
                'startDate' => blank($this->result('startDate')) ? __('manager.subscriptions.form.dateStartRequired') : null,
                'endDate' => match (true) {
                    blank($this->result('endDate')) => __('manager.subscriptions.form.dateEndRequired'),
                    (string) $this->result('endDate') < (string) $this->result('startDate') => __('manager.subscriptions.form.dateEndValid'),
                    default => null,
                },
            ];
        }

        $problems['membership'] = $type->membership && blank($this->result('membership')) ? __('manager.subscriptions.form.membershipRequired') : null;
        $problems += $type->institutional ? $this->problemsOfInstitution($type) : $this->notForInstitutions();

        if ($this->boolean('notify') && (blank($this->journal()->subscription_name) || blank($this->journal()->subscription_email))) {
            $problems['notify'] = __('manager.subscriptions.form.subscriptionContactRequired');
        }

        return array_filter($problems);
    }

    /** @return array<string, string|null> */
    private function problemsOfInstitution(SubscriptionType $type): array
    {
        $current = $this->subscription()?->loadMissing('institutionalSubscription')->institutionalSubscription;
        $institutionId = $this->input('institutionId', $current?->institution_id);

        if ($institutionId === null) {
            return ['institutionId' => __('manager.subscriptions.form.institutionIdValid')];
        }

        $domain = $this->has('domain') ? $this->input('domain') : $current?->domain;
        $isRecognized = filled($domain) || InstitutionIpRange::query()->where('institution_id', $institutionId)->exists();

        return ['domain' => $type->format->includesOnlineAccess() && ! $isRecognized ? __('manager.subscriptions.form.domainIPRangeRequired') : null];
    }

    /** @return array<string, string> */
    private function notForInstitutions(): array
    {
        return collect(['institutionId', 'mailingAddress', 'domain'])
            ->filter($this->filled(...))
            ->mapWithKeys(fn (string $name) => [$name => __('manager.subscriptions.form.typeIdValid')])
            ->all();
    }

    /** What the property will be: as sent, or as it was. */
    private function result(string $name): mixed
    {
        $value = $this->has($name) ? $this->input($name) : $this->subscription()?->getAttribute(self::ATTRIBUTES[$name] ?? Str::snake($name));

        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
    }

    /** Whoever has a role in the journal, or had the subscription before. */
    private function isUserOfJournal(string $attribute, mixed $value, Closure $fail): void
    {
        if ((int) $value !== $this->subscription()?->user_id && ! User::query()->ofContext($this->journal())->whereKey($value)->exists()) {
            $fail('manager.subscriptions.form.userIdValid')->translate();
        }
    }

    /** One that has been deleted stays with the subscriptions that have it. */
    private function isInstitutionOfJournal(string $attribute, mixed $value, Closure $fail): void
    {
        $isCurrent = (int) $value === $this->subscription()?->institutionalSubscription?->institution_id;

        if (! $isCurrent && ! $this->journal()->institutions()->whereKey($value)->exists()) {
            $fail('manager.subscriptions.form.institutionIdValid')->translate();
        }
    }

    private function isNearby(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && ($value < today()->subYears(self::YEARS)->startOfYear()->toDateString() || $value > today()->addYears(self::YEARS)->endOfYear()->toDateString())) {
            $fail("manager.subscriptions.form.{$attribute}Valid")->translate();
        }
    }

    private function journal(): Journal
    {
        return $this->route('context');
    }

    private function subscription(): ?Subscription
    {
        return $this->route('subscription');
    }
}
