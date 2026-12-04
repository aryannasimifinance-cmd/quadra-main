<?php

namespace App\Support;

/**
 * داده‌ی نمایشی در یک روز ثابت ضبط شده (کلید «today» در demo.json).
 * پیش از ورود، همه‌ی تاریخ‌ها به اندازه‌ی چند هفته‌ی کامل جلو می‌روند تا نسبت به امروز تازه باشند.
 * هفته‌ی کامل = روزهای هفته‌ی برنامه‌ها ثابت می‌ماند (آدینه همان جمعه).
 */
class DemoShift
{
    private const DATE = '/(?<!\d)(\d{4})-(\d{1,2})-(\d{1,2})(?!\d)/';

    public static function apply(array $d): array
    {
        // تست‌های خودکار روی همان داده‌ی ثابت نوشته شده‌اند
        if (empty($d['today']) || app()->environment('testing')) {
            return $d;
        }
        $from = (new \DateTimeImmutable($d['today']))->setTime(0, 0);
        $now = (new \DateTimeImmutable('now', new \DateTimeZone(config('app.timezone'))))->setTime(0, 0);
        $diff = (int) $from->diff($now)->format('%r%a');
        // رو به پایین: آنچه در داده گذشته بود گذشته می‌ماند (مسابقه‌ی تمام‌شده به امروز/آینده نمی‌افتد)
        $days = $diff > 0 ? intdiv($diff, 7) * 7 : 0;
        if ($days === 0) {
            return $d;
        }
        $ms = $days * 86400000;
        $walk = function ($x) use (&$walk, $days, $ms) {
            if (is_array($x)) {
                $out = [];
                foreach ($x as $k => $v) {
                    $out[is_string($k) ? self::shiftStr($k, $days) : $k] = $walk($v);
                }

                return $out;
            }
            if (is_string($x)) {
                if (preg_match('/^\d{4}-\d\d-\d\dT/', $x)) {
                    return (new \DateTimeImmutable($x))->modify("+{$days} days")->format('Y-m-d\TH:i:s.v\Z');
                }

                return self::shiftStr($x, $days);
            }
            if ((is_int($x) || is_float($x)) && $x > 1.5e12 && $x < 2.5e12) {
                return $x + $ms;
            }

            return $x;
        };

        return $walk($d);
    }

    private static function shiftStr(string $s, int $days): string
    {
        if (! preg_match(self::DATE, $s)) {
            return $s;
        }

        return preg_replace_callback(self::DATE, function ($m) use ($days) {
            if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return $m[0];
            }
            $t = (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3])))->modify("+{$days} days");
            $pad = $m[2][0] === '0' || $m[3][0] === '0'; // همان قالب اصلی (با صفر = Y-m-d، بی صفر = Y-n-j)

            return $pad ? $t->format('Y-m-d') : $t->format('Y-n-j');
        }, $s);
    }
}
