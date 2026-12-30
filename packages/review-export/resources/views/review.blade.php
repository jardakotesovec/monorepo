<!DOCTYPE html>
<html lang="{{ Pkp\Core\Localization\Languages::toBcp47(app()->getLocale()) }}" dir="{{ Pkp\Core\Localization\Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: sans-serif; max-width: 45rem; margin: 2rem auto; line-height: 1.5; }
    </style>
</head>
<body>
    <p>{{ $contextName }}</p>
    <h1>{{ $title }}</h1>
    <h2>{{ __('user.role.reviewer') }}: {{ $reviewer }}</h2>
    <p>{{ __('common.dateCompleted') }}: {{ $dateCompleted->isoFormat('LL') }}</p>
    @if ($recommendation !== '')
        <p>{{ __('submission.recommendation', ['recommendation' => $recommendation]) }}</p>
    @endif
    @foreach ($answers as $answer)
        <h3>{{ $answer['question'] }}</h3>
        @foreach ($answer['answers'] as $text)
            <p>{!! nl2br(e($text)) !!}</p>
        @endforeach
    @endforeach
    @foreach (['submission.comments.canShareWithAuthor' => $commentsForAuthor, 'submission.comments.cannotShareWithAuthor' => $commentsForEditor] as $heading => $comments)
        @if ($comments)
            <h3>{{ __($heading) }}</h3>
            @foreach ($comments as $text)
                <p>{!! nl2br(e($text)) !!}</p>
            @endforeach
        @endif
    @endforeach
</body>
</html>
