<?php

declare(strict_types=1);

namespace DarkTech\CustomGallery\Domain\Gallery;

final class GallerySlugGenerator
{
    /**
     * @var array<string, string>
     */
    private const TRANSLITERATION_MAP = array(
        'а' => 'a',
        'б' => 'b',
        'в' => 'v',
        'г' => 'g',
        'д' => 'd',
        'е' => 'e',
        'ё' => 'yo',
        'ж' => 'zh',
        'з' => 'z',
        'и' => 'i',
        'й' => 'y',
        'к' => 'k',
        'л' => 'l',
        'м' => 'm',
        'н' => 'n',
        'о' => 'o',
        'п' => 'p',
        'р' => 'r',
        'с' => 's',
        'т' => 't',
        'у' => 'u',
        'ф' => 'f',
        'х' => 'h',
        'ц' => 'ts',
        'ч' => 'ch',
        'ш' => 'sh',
        'щ' => 'sch',
        'ъ' => '',
        'ы' => 'y',
        'ь' => '',
        'э' => 'e',
        'ю' => 'yu',
        'я' => 'ya',
    );

    public function generate(string $name): string
    {
        $normalizedName = mb_strtolower(trim($name));
        $transliteratedName = strtr($normalizedName, self::TRANSLITERATION_MAP);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $transliteratedName);
        $slug = trim((string) $slug, '-');

        if ($slug === '') {
            return 'gallery';
        }

        return $slug;
    }
}
