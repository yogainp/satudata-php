<?php

use App\Support\Format;

if (! function_exists('portal')) {
    function portal(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? config('portal') : config('portal.'.$key, $default);
    }
}

if (! function_exists('format_number')) {
    function format_number(mixed $value, int $decimals = 2): string
    {
        return Format::number($value, $decimals);
    }
}

if (! function_exists('format_delta')) {
    function format_delta(mixed $value, int $decimals = 2): string
    {
        return Format::delta($value, $decimals);
    }
}

if (! function_exists('clean_title')) {
    function clean_title(?string $title): string
    {
        return Format::cleanTitle($title ?? '');
    }
}

if (! function_exists('is_province_code')) {
    function is_province_code(?string $code): bool
    {
        return $code === config('portal.provinceCode');
    }
}

if (! function_exists('js_json')) {
    function js_json(mixed $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

if (! function_exists('is_region_code')) {
    function is_region_code(?string $code): bool
    {
        $province = (string) config('portal.provinceCode');

        return $code !== null && $code !== $province && str_starts_with($code, substr($province, 0, 2));
    }
}
