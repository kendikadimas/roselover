<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Meta dirender server (resources/views/app.blade.php) supaya terbaca tanpa JavaScript. */
class Seo
{
    public static function url(string $path, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = trim($path, '/');
        $prefixed = $locale === 'en' ? trim("en/$path", '/') : $path;

        return rtrim((string) config('app.url'), '/').'/'.$prefixed;
    }

    /**
     * @param  array<string, mixed>|null  $jsonLd
     * @return array<string, mixed>
     */
    public static function make(string $title, string $description, string $path, ?string $image = null, ?array $jsonLd = null, bool $noindex = false, string $type = 'website'): array
    {
        $canonicalPath = $path;

        return [
            'title' => $title.' — '.config('shop.brand.name'),
            'description' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? ''), 155),
            'canonical' => self::url($canonicalPath),
            'alternates' => [
                'id' => self::url($canonicalPath, 'id'),
                'en' => self::url($canonicalPath, 'en'),
                'x-default' => self::url($canonicalPath, 'id'),
            ],
            'image' => $image,
            'type' => $type,
            'jsonLd' => $jsonLd,
            'noindex' => $noindex || ! config('shop.indexable'),
        ];
    }
}
