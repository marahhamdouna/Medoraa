@php
    $arabic = request()->cookie('dw_language') !== 'en';
    $code = trim($__env->yieldContent('code'));
    $copy = [
        '401' => ['يلزم تسجيل الدخول', 'Sign in required', 'سجّل الدخول إلى حسابك للمتابعة.', 'Sign in to your account to continue.'],
        '403' => ['لا تملك صلاحية الوصول', 'Access denied', 'راجع الصفحة المناسبة لحسابك.', 'Use the page available for your account.'],
        '404' => ['الصفحة غير موجودة', 'Page not found', 'تأكّد من الرابط أو ارجع للرئيسية.', 'Check the address or return home.'],
        '419' => ['انتهت صلاحية الجلسة', 'Session expired', 'ارجع للرئيسية وأعد المحاولة.', 'Return home and try again.'],
        '429' => ['محاولات كثيرة', 'Too many attempts', 'انتظر قليلًا ثم أعد المحاولة.', 'Wait a moment and try again.'],
        '503' => ['الخدمة غير متاحة مؤقتًا', 'Temporarily unavailable', 'حاول مجددًا بعد قليل.', 'Please try again shortly.'],
    ][$code] ?? ['تعذّر تحميل الصفحة', 'Could not load the page', 'ارجع للرئيسية أو حاول مجددًا بعد قليل.', 'Return home or try again shortly.'];
@endphp
<!doctype html>
<html lang="{{ $arabic ? 'ar' : 'en' }}" dir="{{ $arabic ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/svg+xml" href="/favicon/mark.svg">
    <title>{{ $copy[$arabic ? 0 : 1] }} | Medora</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; align-content: center; background: #f7f9fd; color: #142349; font: 1rem/1.75 system-ui,sans-serif; }
        main { width: min(92%, 640px); margin: 2rem auto; padding: clamp(24px, 7vw, 58px); background: white; border: 1px solid #dce3f0; border-radius: 20px; }
        .brand { display: inline-flex; align-items: center; gap: 9px; color: #142349; font-weight: 750; text-decoration: none; }
        .mark { width: 25px; height: 25px; background: #3046c7; border-radius: 50% 50% 50% 8%; border: 4px solid #3046c7; box-shadow: inset 0 0 0 4px #aff9ec; }
        .code { color: #3046c7; font-weight: 700; margin-top: 26px; }
        h1 { line-height: 1.25; margin: 8px 0 12px; font-size: clamp(26px, 5vw, 42px); }
        p { margin: 0; color: #4d5e7b; }
        .home { display: inline-block; margin-top: 26px; padding: 10px 16px; border-radius: 10px; background: #3046c7; color: white; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid #ba7428; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <a class="brand" dir="ltr" href="{{ url('/') }}"><span class="mark" aria-hidden="true"></span>Medora</a>
        <div class="code" dir="ltr">{{ $code }}</div>
        <h1>{{ $copy[$arabic ? 0 : 1] }}</h1>
        <p>{{ $copy[$arabic ? 2 : 3] }}</p>
        <a class="home" href="{{ url('/') }}">{{ $arabic ? 'العودة إلى الرئيسية' : 'Back to home' }}</a>
    </main>
</body>
</html>
