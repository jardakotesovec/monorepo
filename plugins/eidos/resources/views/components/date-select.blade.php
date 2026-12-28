{{-- A date from three lists. A year alone, or a year and a month, are enough. --}}
@props([
    /** Beginning of the names of the fields, e.g. "dateFrom" */
    'name',
    'legend',
    /** @var array{year: int|null, month: int|null, day: int|null} */
    'value',
    /** @var list<int> */
    'years',
])

@php
    $years = collect($years)->push($value['year'])->filter()->unique()->sortDesc();
    $parts = [
        'Year' => [__('common.year'), $years->combine($years), $value['year']],
        'Month' => [__('common.month'), collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => Illuminate\Support\Carbon::create(2020, $month)->translatedFormat('M')]), $value['month']],
        'Day' => [__('common.day'), collect(range(1, 31))->combine(range(1, 31)), $value['day']],
    ];
@endphp

<fieldset {{ $attributes->class('date-select') }}>
    <legend>{{ $legend }}</legend>
    <div class="date-select-fields">
        @foreach ($parts as $part => [$label, $options, $chosen])
            <div class="date-select-field date-select-field-{{ strtolower($part) }}">
                <label for="{{ $name.$part }}">{{ $label }}</label>
                <select id="{{ $name.$part }}" name="{{ $name.$part }}">
                    <option value=""></option>
                    @foreach ($options as $option => $text)
                        <option value="{{ $option }}" @selected($option === $chosen)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>
</fieldset>
