<?php

use Illuminate\Support\Facades\Route;

// اپ (خروجی build فرانت در public/spa.html)؛ هر مسیری غیر از api به همان صفحه می‌رسد
$spa = function () {
    // «/app/» → «/app» تا آدرس‌های نسبی فایل‌های اپ (./assets) درست باز شوند
    $path = request()->getPathInfo();
    if ($path !== '/' && str_ends_with($path, '/')) {
        return redirect(rtrim($path, '/').(request()->getQueryString() ? '?'.request()->getQueryString() : ''), 301);
    }
    $file = public_path('spa.html');
    abort_unless(is_file($file), 404, 'Frontend is not built. Run: cd frontend && npm run build');

    return response(file_get_contents($file), 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-cache']);
};

// صفحه‌ی اول = لندینگ؛ خود اپ در /app
// برگشت از درگاه (?pay=) و لینک دعوت (?invite=) که به ریشه بیایند به اپ فرستاده می‌شوند
Route::get('/', function () use ($spa) {
    if (request()->hasAny(['pay', 'invite'])) {
        return redirect('/app?'.http_build_query(request()->only(['pay', 'invite'])));
    }
    $landing = public_path('landing.html');

    return is_file($landing)
        ? response(file_get_contents($landing), 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-cache'])
        : $spa();
});
Route::get('/app', $spa);
Route::fallback(fn () => request()->is('api/*') ? response()->json(['error' => 'notfound'], 404) : $spa());
