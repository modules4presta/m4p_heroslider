<?php

/**
 * m4p_heroslider
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The starting slides of a fresh install, so the home page opens with a slider before anyone
 * uploads a photo. A shop that already has slides is left alone.
 */
class M4pHeroSeed
{
    /** Texts per language: Polish for a Polish language, English for every other one. */
    private const SLIDES = [
        [
            'image' => 'hero-1.jpg',
            'link' => 'new-products',
            'pl' => [
                'kicker' => 'Nowości',
                'title' => 'Wszystko, czego potrzebujesz, w jednym miejscu',
                'text' => 'Przeglądaj katalog, porównuj ceny i zamawiaj o dowolnej porze.',
                'cta_text' => 'Zobacz nowości',
            ],
            'en' => [
                'kicker' => 'New in',
                'title' => 'Everything you need in one place',
                'text' => 'Browse the catalogue, compare prices and order at any time.',
                'cta_text' => 'See what is new',
            ],
        ],
        [
            'image' => 'hero-2.jpg',
            'link' => 'category',
            'pl' => [
                'kicker' => 'Wyszukiwarka',
                'title' => 'Znajdź produkt po nazwie, indeksie albo kodzie EAN',
                'text' => 'Podpowiedzi pojawiają się w trakcie pisania.',
                'cta_text' => 'Przejdź do katalogu',
            ],
            'en' => [
                'kicker' => 'Search',
                'title' => 'Find a product by name, reference or EAN code',
                'text' => 'Suggestions show up as you type.',
                'cta_text' => 'Browse the catalogue',
            ],
        ],
    ];

    /**
     * @return int slides created
     */
    public static function run(int $idShop): int
    {
        if (M4pHeroSlide::getSlides($idShop, (int) Configuration::get('PS_LANG_DEFAULT'), false) !== []) {
            return 0;
        }

        $created = 0;
        foreach (self::SLIDES as $position => $definition) {
            if (self::addSlide($idShop, $position, $definition)) {
                ++$created;
            }
        }

        return $created;
    }

    /**
     * @param array<string, mixed> $definition
     */
    private static function addSlide(int $idShop, int $position, array $definition): bool
    {
        $image = M4pHeroMedia::storeImage(__DIR__ . '/../views/img/seed/' . $definition['image']);
        if ($image === '') {
            return false;
        }

        $slide = new M4pHeroSlide();
        $slide->id_shop = $idShop;
        $slide->position = $position + 1;
        $slide->image = $image;
        foreach (Language::getLanguages(false) as $language) {
            $idLang = (int) $language['id_lang'];
            $texts = $definition[$language['iso_code'] === 'pl' ? 'pl' : 'en'];
            foreach ($texts as $field => $value) {
                $slide->{$field}[$idLang] = $value;
            }
            $slide->cta_url[$idLang] = self::path(self::url($definition['link'], $idShop, $idLang), $idShop);
        }

        if ($slide->add()) {
            return true;
        }
        M4pHeroMedia::delete($image);

        return false;
    }

    /** A shop page, or for 'category' the first top-level category of the shop (the home page without one). */
    private static function url(string $page, int $idShop, int $idLang): string
    {
        $link = Context::getContext()->link;
        if ($page !== 'category') {
            return $link->getPageLink($page, true, $idLang);
        }

        $shop = new Shop($idShop);
        $idCategory = (int) Db::getInstance()->getValue(
            'SELECT c.`id_category` FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . $idShop . '
             WHERE c.`id_parent` = ' . (int) $shop->id_category . ' AND c.`active` = 1
             ORDER BY cs.`position`',
        );

        return $idCategory > 0 ? $link->getCategoryLink($idCategory, null, $idLang) : $link->getPageLink('index', true, $idLang);
    }

    /**
     * The address from the shop root without the domain, e.g. "/en/new-products"; the module adds the shop
     * address when it shows the button.
     */
    private static function path(string $url, int $idShop): string
    {
        $parts = parse_url($url);
        $path = (string) ($parts['path'] ?? '/');
        $shop = new Shop($idShop);
        $root = rtrim($shop->physical_uri . $shop->virtual_uri, '/');
        if ($root !== '' && strpos($path, $root . '/') === 0) {
            $path = substr($path, strlen($root));
        }

        return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
    }
}
