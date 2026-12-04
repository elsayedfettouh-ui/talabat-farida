<?php

namespace App\Support;

/**
 * Flat product illustrations from the approved preview, drawn with c1, c2 and white only.
 * Shown in place of product photos while the catalog is mock data (D-024).
 */
final class Art
{
    public const SHAPES = [
        'pot' => '<path d="M42 104H24v24h18M158 104h18v24h-18" fill="none" stroke="var(--c1)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M40 92h120v64a22 22 0 0 1-22 22H62a22 22 0 0 1-22-22z" fill="var(--c1)"/><rect x="40" y="116" width="120" height="16" rx="0" fill="var(--c2)"/><path d="M46 76a54 34 0 0 1 108 0z" fill="var(--c2)"/><rect x="34" y="76" width="132" height="12" rx="6" fill="var(--c1)"/><circle cx="100" cy="36" r="11" fill="var(--c1)"/>',
        'pan' => '<path d="M130 80 176 42" fill="none" stroke="var(--c1)" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/><circle cx="82" cy="110" r="64" fill="var(--c1)"/><circle cx="82" cy="110" r="48" fill="var(--c2)"/><circle cx="80" cy="112" r="25" fill="#fff"/><circle cx="80" cy="112" r="11" fill="var(--c2)"/>',
        'kettle' => '<path d="M138 76c42 0 42 66 8 78" fill="none" stroke="var(--c1)" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/><path d="M64 78 28 64l26 58z" fill="var(--c2)"/><path d="M66 62h68l18 106H48z" fill="var(--c2)"/><rect x="62" y="46" width="76" height="18" rx="8" fill="var(--c1)"/><circle cx="100" cy="36" r="10" fill="var(--c1)"/><rect x="44" y="164" width="112" height="18" rx="9" fill="var(--c1)"/><rect x="91" y="86" width="18" height="58" rx="9" fill="var(--c1)"/>',
        'utensils' => '<path d="M80 104V56" fill="none" stroke="var(--c2)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><circle cx="80" cy="40" r="17" fill="var(--c2)"/><path d="M104 104V58" fill="none" stroke="var(--c1)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><rect x="92" y="18" width="24" height="46" rx="5" fill="var(--c1)"/><path d="M130 104V58" fill="none" stroke="var(--c2)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="M119 26v22a11 11 0 0 0 22 0V26M130 26v30" fill="none" stroke="var(--c2)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M56 100h88l-8 76a9 9 0 0 1-9 8H73a9 9 0 0 1-9-8z" fill="var(--c1)"/><path d="M59 128h82l-2 18H61z" fill="var(--c2)"/>',
        'board' => '<rect x="84" y="18" width="32" height="40" rx="12" fill="var(--c2)"/><rect x="44" y="40" width="112" height="142" rx="16" fill="var(--c2)"/><circle cx="100" cy="36" r="7" fill="#fff"/><path d="M84 66h8c18 0 26 22 26 52H84z" fill="var(--c1)"/><rect x="84" y="124" width="18" height="42" rx="7" fill="var(--c1)"/>',
        'mug' => '<path d="M142 84h10a24 24 0 0 1 0 54h-12" fill="none" stroke="var(--c1)" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/><path d="M48 62h96v88a26 26 0 0 1-26 26H74a26 26 0 0 1-26-26z" fill="var(--c1)"/><rect x="48" y="104" width="96" height="26" rx="0" fill="var(--c2)"/><path d="M80 46c-8-9 8-14 0-24M112 46c-8-9 8-14 0-24" fill="none" stroke="var(--c2)" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>',
        'plates' => '<circle cx="100" cy="102" r="78" fill="var(--c1)"/><circle cx="100" cy="102" r="64" fill="#fff"/><circle cx="100" cy="102" r="46" fill="var(--c2)"/>',
        'basket' => '<path d="M60 78c0-64 80-64 80 0" fill="none" stroke="var(--c1)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M34 84h132l-14 90a10 10 0 0 1-10 8H58a10 10 0 0 1-10-8z" fill="var(--c2)"/><rect x="26" y="74" width="148" height="18" rx="9" fill="var(--c1)"/><path d="M74 112l5 50M100 112v50M126 112l-5 50" fill="none" stroke="var(--c1)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>',
        'jar' => '<rect x="60" y="24" width="80" height="26" rx="8" fill="var(--c1)"/><path d="M58 58h84a12 12 0 0 1 12 12v96a16 16 0 0 1-16 16H62a16 16 0 0 1-16-16V70a12 12 0 0 1 12-12z" fill="var(--c2)"/><rect x="66" y="90" width="68" height="56" rx="6" fill="var(--c1)"/><path d="M82 111h36M82 127h22" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>',
        'bucket' => '<path d="M46 76c0-68 108-68 108 0" fill="none" stroke="var(--c1)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="M40 80h120l-14 94a10 10 0 0 1-10 8H64a10 10 0 0 1-10-8z" fill="var(--c2)"/><rect x="32" y="68" width="136" height="18" rx="9" fill="var(--c1)"/><path d="M47 116h106l-3 18H50z" fill="var(--c1)"/>',
        'spray' => '<circle cx="44" cy="34" r="6" fill="var(--c2)"/><circle cx="30" cy="24" r="5" fill="var(--c2)"/><circle cx="30" cy="44" r="5" fill="var(--c2)"/><path d="M86 58c-2 12-8 18-16 22" fill="none" stroke="var(--c1)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/><path d="M62 24h58a12 12 0 0 1 12 12v26H84V46H62z" fill="var(--c1)"/><rect x="86" y="60" width="30" height="24" rx="2" fill="var(--c1)"/><path d="M80 84h42c4 14 22 22 22 46v38a14 14 0 0 1-14 14H72a14 14 0 0 1-14-14v-38c0-24 18-32 22-46z" fill="var(--c2)"/><rect x="58" y="120" width="86" height="34" rx="0" fill="var(--c1)"/>',
        'blender' => '<path d="M136 50h26v46h-32" fill="none" stroke="var(--c1)" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M58 38h84l-12 86H70z" fill="var(--c2)"/><rect x="50" y="20" width="100" height="18" rx="7" fill="var(--c1)"/><path d="M82 64h22M84 84h14" fill="none" stroke="var(--c1)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><path d="M70 124h60l14 48a8 8 0 0 1-8 10H64a8 8 0 0 1-8-10z" fill="var(--c1)"/><circle cx="100" cy="154" r="13" fill="var(--c2)"/>',
    ];

    public static function svg(string $key, bool $onGold = false): string
    {
        $shape = self::SHAPES[$key] ?? self::SHAPES['basket'];
        if ($onGold) {
            $shape = str_replace('var(--c2)', '#fff', $shape);
        }

        return '<svg viewBox="0 0 200 200" aria-hidden="true">'.$shape.'</svg>';
    }
}
