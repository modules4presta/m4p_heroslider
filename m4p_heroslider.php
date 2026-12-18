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

require_once __DIR__ . '/classes/M4pHeroMedia.php';
require_once __DIR__ . '/classes/M4pHeroSlide.php';
require_once __DIR__ . '/classes/M4pHeroSeed.php';

class M4p_heroslider extends Module
{
    public const CONFIG_PHOTO_SECONDS = 'M4P_HEROSLIDER_PHOTO_SECONDS';
    private const DEFAULT_PHOTO_SECONDS = 7;
    private const LANG_FIELDS = ['kicker', 'title', 'text', 'cta_text', 'cta_url', 'cta2_text', 'cta2_url'];
    /** Module that tells the shop view (company or consumer); without it every slide is shown in both views. */
    private const CORE_MODULE = 'm4p_core';

    public function __construct()
    {
        $this->name = 'm4p_heroslider';
        $this->tab = 'front_office_features';
        $this->version = '1.4.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Hero slider', [], 'Modules.M4pheroslider.Admin');
        $this->description = $this->trans('Full-width home page slider with video and photo slides that advance on their own.', [], 'Modules.M4pheroslider.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        if (
            !parent::install()
            || !$this->runSql('install')
            || !$this->registerHook(['displayHome', 'displayAfterTitleTag', 'actionFrontControllerSetMedia'])
            || !Configuration::updateValue(self::CONFIG_PHOTO_SECONDS, self::DEFAULT_PHOTO_SECONDS)
        ) {
            return false;
        }
        foreach (Shop::getShops(false, null, true) as $idShop) {
            M4pHeroSeed::run((int) $idShop);
        }

        return true;
    }

    public function uninstall(): bool
    {
        foreach (M4pHeroSlide::getSlides((int) $this->context->shop->id, (int) Configuration::get('PS_LANG_DEFAULT'), false) as $row) {
            M4pHeroMedia::delete((string) $row['image']);
            M4pHeroMedia::delete((string) $row['video']);
        }
        Configuration::deleteByName(self::CONFIG_PHOTO_SECONDS);

        return $this->runSql('uninstall') && parent::uninstall();
    }

    private function runSql(string $step): bool
    {
        foreach ((array) (include __DIR__ . '/sql/' . $step . '.php') as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    // ---- Back office -------------------------------------------------------------------------

    private const PAGE_ID = 'm4p-heroslider';
    private const SUBMIT = 'submitM4pHeroSlider';
    private const NEW_SLIDE = 'new';

    /** @var array<string, string> errors of the last save, by slide key (id or "new"), shown in that slide's dialog */
    private $slideErrors = [];

    public function getContent(): string
    {
        $action = (string) Tools::getValue('m4p_action');
        if ($action !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->answerJson($this->runAction($action));
        }
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $alerts = $this->saveAll();
        } elseif (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4pheroslider.Admin')];
        }
        if (Shop::isFeatureActive()) {
            $alerts[] = ['type' => 'info', 'text' => $this->trans('The slides belong to the shop selected above.', [], 'Modules.M4pheroslider.Admin')];
        }

        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        $controller->addCSS($this->_path . 'views/css/back.css?v=' . filemtime(__DIR__ . '/views/css/back.css'), 'all');
        $controller->addJS($this->_path . 'views/js/m4p-admin.js?v=' . filemtime(__DIR__ . '/views/js/m4p-admin.js'));
        $controller->addJS($this->_path . 'views/js/back.js?v=' . filemtime(__DIR__ . '/views/js/back.js'));

        $page = $this->adminPage($alerts);
        $this->context->smarty->assign('m4p_page', $page);
        $page['tabs'][0]['cards'][0]['fields'][0]['html'] = $this->renderSlides();
        $this->context->smarty->assign('m4p_page', $page);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    /** @param array{ok: bool, message?: string} $result */
    private function answerJson(array $result): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($result));
    }

    /**
     * Actions of the slide list that apply at once: show or hide, delete, order.
     *
     * @return array{ok: bool, message?: string}
     */
    private function runAction(string $action): array
    {
        $idShop = (int) $this->context->shop->id;
        if ($action === 'order') {
            $ids = array_map('intval', (array) Tools::getValue('ids'));
            $own = array_map(static function (array $row): int {
                return (int) $row['id_m4p_heroslider_slide'];
            }, M4pHeroSlide::getSlides($idShop, (int) $this->context->language->id, false));
            if ($ids === [] || array_diff($ids, $own) !== [] || count(array_unique($ids)) !== count($own)) {
                return ['ok' => false, 'message' => $this->trans('The list of slides has changed. Reload the page and set the order again.', [], 'Modules.M4pheroslider.Admin')];
            }
            foreach ($ids as $position => $id) {
                Db::getInstance()->update(M4pHeroSlide::TABLE, ['position' => $position + 1], '`id_m4p_heroslider_slide` = ' . $id);
            }

            return ['ok' => true];
        }
        $slide = new M4pHeroSlide((int) Tools::getValue('id_slide'));
        if (!Validate::isLoadedObject($slide) || (int) $slide->id_shop !== $idShop) {
            return ['ok' => false, 'message' => $this->trans('This slide no longer exists. Reload the page.', [], 'Modules.M4pheroslider.Admin')];
        }
        if ($action === 'visible') {
            $slide->active = (bool) Tools::getValue('value');

            return ['ok' => (bool) $slide->update()];
        }
        if ($action === 'delete') {
            return ['ok' => (bool) $slide->delete()];
        }

        return ['ok' => false];
    }

    /**
     * Saves the photo slide time and every slide of the form; nothing is saved when a field is wrong.
     *
     * @return array<int, array{type: string, text: string}>
     */
    private function saveAll(): array
    {
        $seconds = (int) Tools::getValue(self::CONFIG_PHOTO_SECONDS);
        if ($seconds < 3 || $seconds > 30) {
            return [['type' => 'danger', 'text' => $this->trans('Photo slide time: a number of seconds between 3 and 30. Nothing was saved.', [], 'Modules.M4pheroslider.Admin')]];
        }
        $slides = [];
        foreach ($this->shopSlideIds() as $id) {
            if (Tools::getIsset($this->fieldName((string) $id, 'max_seconds'))) {
                $slides[(string) $id] = new M4pHeroSlide($id);
            }
        }
        if ($this->newSlideFilled()) {
            $slides[self::NEW_SLIDE] = new M4pHeroSlide();
        }
        foreach ($slides as $key => $slide) {
            $this->fillSlide($slide, (string) $key);
            $error = $this->slideError($slide, (string) $key);
            if ($error !== '') {
                $this->slideErrors[(string) $key] = $error;
            }
        }
        if ($this->slideErrors !== []) {
            return [['type' => 'danger', 'text' => $this->trans('Some slides have errors, so nothing was saved. The slide with the error is open.', [], 'Modules.M4pheroslider.Admin')]];
        }

        Configuration::updateValue(self::CONFIG_PHOTO_SECONDS, $seconds);
        $fileErrors = [];
        foreach ($slides as $key => $slide) {
            $error = $this->storeMedia($slide, (string) $key);
            if ($error !== '') {
                $fileErrors[] = $error;
            }
            if (!$slide->image && !$slide->video) {
                continue;
            }
            $slide->id ? $slide->update() : $slide->add();
        }
        if ($fileErrors !== []) {
            return [['type' => 'danger', 'text' => implode(' ', $fileErrors)]];
        }
        Tools::redirectAdmin($this->adminUrl(['saved' => 1]));

        return [];
    }

    /** @return int[] */
    private function shopSlideIds(): array
    {
        return array_map(static function (array $row): int {
            return (int) $row['id_m4p_heroslider_slide'];
        }, M4pHeroSlide::getSlides((int) $this->context->shop->id, (int) $this->context->language->id, false));
    }

    private function fieldName(string $key, string $field): string
    {
        return 's' . $key . '_' . $field;
    }

    /** The new-slide dialog counts only when something was typed or chosen in it. */
    private function newSlideFilled(): bool
    {
        foreach (self::LANG_FIELDS as $field) {
            foreach (Language::getIDs(false) as $idLang) {
                if (trim((string) Tools::getValue($this->fieldName(self::NEW_SLIDE, $field) . '_' . $idLang)) !== '') {
                    return true;
                }
            }
        }

        return $this->uploadedFile($this->fieldName(self::NEW_SLIDE, 'image')) !== null
            || $this->uploadedFile($this->fieldName(self::NEW_SLIDE, 'video')) !== null;
    }

    private function fillSlide(M4pHeroSlide $slide, string $key): void
    {
        foreach (self::LANG_FIELDS as $field) {
            foreach (Language::getIDs(false) as $idLang) {
                $slide->{$field}[$idLang] = trim((string) Tools::getValue($this->fieldName($key, $field) . '_' . $idLang));
            }
        }
        $slide->max_seconds = max(0, min(600, (int) Tools::getValue($this->fieldName($key, 'max_seconds'))));
        $audience = (string) Tools::getValue($this->fieldName($key, 'audience'));
        $slide->audience = in_array($audience, M4pHeroSlide::AUDIENCES, true) ? $audience : M4pHeroSlide::AUDIENCE_ALL;
        $view = (string) Tools::getValue($this->fieldName($key, 'view'));
        $slide->view = in_array($view, M4pHeroSlide::VIEWS, true) ? $view : M4pHeroSlide::VIEW_BOTH;
        if (!$slide->id) {
            $slide->active = true;
        }
    }

    private function slideError(M4pHeroSlide $slide, string $key): string
    {
        $errors = [];
        if (trim((string) ($slide->title[(int) Configuration::get('PS_LANG_DEFAULT')] ?? '')) === '') {
            $errors[] = $this->trans('Fill in the title.', [], 'Modules.M4pheroslider.Admin');
        }
        $keepsVideo = $slide->video && !Tools::getValue($this->fieldName($key, 'remove_video'));
        $hasMedia = $slide->image || $keepsVideo
            || $this->uploadedFile($this->fieldName($key, 'image')) !== null
            || $this->uploadedFile($this->fieldName($key, 'video')) !== null;
        if (!$hasMedia) {
            $errors[] = $this->trans('Add a photo or a video.', [], 'Modules.M4pheroslider.Admin');
        }
        foreach (['cta_url', 'cta2_url'] as $field) {
            foreach ((array) $slide->{$field} as $url) {
                if ($url !== '' && !Validate::isUrlOrEmpty($url)) {
                    $errors[] = $this->trans('Enter the button address as a full address or a path, e.g. /new-products.', [], 'Modules.M4pheroslider.Admin');
                    break 2;
                }
            }
        }

        return implode(' ', $errors);
    }

    /** Stores the chosen files of a slide; returns what went wrong, or an empty string. */
    private function storeMedia(M4pHeroSlide $slide, string $key): string
    {
        $errors = [];
        if (Tools::getValue($this->fieldName($key, 'remove_video'))) {
            M4pHeroMedia::delete((string) $slide->video);
            $slide->video = '';
        }
        $video = $this->uploadedFile($this->fieldName($key, 'video'));
        if ($video !== null) {
            $name = M4pHeroMedia::storeVideo($video, $this->uploadLimit());
            if ($name === '') {
                $errors[] = $this->trans('The video was not saved. Choose an MP4 or WebM file up to %size% MB.', ['%size%' => (int) ($this->uploadLimit() / 1048576)], 'Modules.M4pheroslider.Admin');
            } else {
                M4pHeroMedia::delete((string) $slide->video);
                $slide->video = $name;
            }
        }
        // The photo field wins; without it the first video frame captured in the browser becomes the poster.
        $image = $this->uploadedFile($this->fieldName($key, 'image'))
            ?? ($video !== null || ($slide->video && !$slide->image) ? $this->uploadedFile($this->fieldName($key, 'poster')) : null);
        if ($image !== null) {
            $name = M4pHeroMedia::storeImage($image);
            if ($name === '') {
                $errors[] = $this->trans('The photo was not saved. Choose a JPG, PNG or WEBP file up to 8 MB.', [], 'Modules.M4pheroslider.Admin');
            } else {
                M4pHeroMedia::delete((string) $slide->image);
                $slide->image = $name;
            }
        }
        if ($errors === []) {
            return '';
        }
        $title = (string) ($slide->title[(int) $this->context->language->id] ?? '');

        return ($title !== '' ? $title . ': ' : '') . implode(' ', $errors);
    }

    private function uploadedFile(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || (int) $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return null;
        }

        return (string) $file['tmp_name'];
    }

    /** The largest upload PHP accepts, in bytes. */
    private function uploadLimit(): int
    {
        $limits = array_map(static function (string $key): int {
            $value = trim((string) ini_get($key));
            $number = (int) $value;
            $unit = strtolower(substr($value, -1));

            return $number * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][$unit] ?? 1);
        }, ['upload_max_filesize', 'post_max_size']);

        return max(1, min(array_filter($limits) ?: [8388608]));
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;
        $seconds = Tools::isSubmit(self::SUBMIT) ? (string) Tools::getValue(self::CONFIG_PHOTO_SECONDS) : (string) ((int) Configuration::get(self::CONFIG_PHOTO_SECONDS) ?: self::DEFAULT_PHOTO_SECONDS);

        return [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'multipart' => true,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HS',
                'name' => $this->displayName,
                'purpose' => $this->trans('Slides with a photo or a video and buttons at the top of the home page.', [], 'Modules.M4pheroslider.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4pheroslider.Admin') : $this->trans('Disabled', [], 'Modules.M4pheroslider.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4pheroslider.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4pheroslider.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4pheroslider.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [
                ['id' => 'content', 'label' => $this->trans('Content', [], 'Modules.M4pheroslider.Admin'), 'cards' => [[
                    'title' => $this->trans('Slides', [], 'Modules.M4pheroslider.Admin'),
                    'desc' => $this->trans('Drag the handle or use the arrow keys on it to change the order. The switch hides a slide at once.', [], 'Modules.M4pheroslider.Admin'),
                    'action' => ['label' => $this->trans('Add a slide', [], 'Modules.M4pheroslider.Admin'), 'icon' => 'plus', 'dialog' => self::PAGE_ID . '-slide-' . self::NEW_SLIDE],
                    'fields' => [['type' => 'html', 'html' => '']],
                ]]],
                ['id' => 'behaviour', 'label' => $this->trans('Behaviour', [], 'Modules.M4pheroslider.Admin'), 'cards' => [[
                    'title' => $this->trans('Display time', [], 'Modules.M4pheroslider.Admin'),
                    'desc' => $this->trans('How long a photo slide lasts.', [], 'Modules.M4pheroslider.Admin'),
                    'fields' => [[
                        'type' => 'number', 'name' => self::CONFIG_PHOTO_SECONDS, 'value' => $seconds, 'min' => 3, 'max' => 30,
                        'unit' => $this->trans('s', [], 'Modules.M4pheroslider.Admin'),
                        'label' => $this->trans('Photo slide time', [], 'Modules.M4pheroslider.Admin'),
                        'help' => $this->trans('How long a photo slide stays before the next one. A video slide moves on when the video ends.', [], 'Modules.M4pheroslider.Admin'),
                    ]],
                ]]],
            ],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4pheroslider.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4pheroslider.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4pheroslider.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4pheroslider.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4pheroslider.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4pheroslider.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4pheroslider.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4pheroslider.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4pheroslider.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4pheroslider.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4pheroslider.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4pheroslider.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4pheroslider.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4pheroslider.Admin'),
                'cancel' => $this->trans('Cancel', [], 'Modules.M4pheroslider.Admin'),
                'saved_now' => $this->trans('Saved.', [], 'Modules.M4pheroslider.Admin'),
                'order_saved' => $this->trans('Order saved.', [], 'Modules.M4pheroslider.Admin'),
                'action_error' => $this->trans('Not saved. Reload the page and try again.', [], 'Modules.M4pheroslider.Admin'),
                'file_pending' => $this->trans('saved with the changes', [], 'Modules.M4pheroslider.Admin'),
            ],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4pheroslider.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4pheroslider.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4pheroslider.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $rows = M4pHeroSlide::getSlides((int) $this->context->shop->id, (int) $this->context->language->id, false);
        $total = count($rows);
        $count = static function (callable $test) use ($rows): int {
            return count(array_filter($rows, $test));
        };
        $visible = $count(static function (array $row): bool {
            return (bool) $row['active'];
        });
        $video = $count(static function (array $row): bool {
            return (string) $row['video'] !== '';
        });
        $limited = $count(static function (array $row): bool {
            return $row['audience'] !== M4pHeroSlide::AUDIENCE_ALL || $row['view'] !== M4pHeroSlide::VIEW_BOTH;
        });
        $of = $this->trans('of %total%', ['%total%' => $total], 'Modules.M4pheroslider.Admin');

        return [
            [
                'label' => $this->trans('Visible slides', [], 'Modules.M4pheroslider.Admin'), 'value' => $visible, 'suffix' => $of,
                'state' => $visible > 0 ? 'ok' : 'warning',
                'state_label' => $visible > 0 ? $this->trans('Fine', [], 'Modules.M4pheroslider.Admin') : $this->trans('The slider is not shown', [], 'Modules.M4pheroslider.Admin'),
                'note' => $visible > 0 ? '' : $this->trans('Turn on at least one slide', [], 'Modules.M4pheroslider.Admin'),
            ],
            [
                'label' => $this->trans('Slides with a video', [], 'Modules.M4pheroslider.Admin'), 'value' => $video, 'suffix' => $of,
                'state' => $video > 0 ? 'ok' : 'empty', 'state_label' => $this->trans('Information', [], 'Modules.M4pheroslider.Admin'),
            ],
            [
                'label' => $this->trans('For some customers only', [], 'Modules.M4pheroslider.Admin'), 'value' => $limited,
                'state' => $limited > 0 ? 'ok' : 'empty', 'state_label' => $this->trans('Information', [], 'Modules.M4pheroslider.Admin'),
            ],
        ];
    }

    /** The slide table with one edit dialog per slide and one for a new slide. */
    private function renderSlides(): string
    {
        $idLang = (int) $this->context->language->id;
        $failed = Tools::isSubmit(self::SUBMIT) && $this->slideErrors !== [];
        $rows = [];
        $dialogs = [];
        foreach (M4pHeroSlide::getSlides((int) $this->context->shop->id, $idLang, false) as $index => $row) {
            $id = (int) $row['id_m4p_heroslider_slide'];
            $image = M4pHeroMedia::imageSources((string) $row['image']);
            $rows[] = [
                'id' => $id,
                'number' => $index + 1,
                'dialog' => self::PAGE_ID . '-slide-' . $id,
                'title' => (string) $row['title'],
                'kicker' => (string) $row['kicker'],
                'thumb' => $image['formats']['webp'][1] ?? $image['src_m'] ?? '',
                'video' => (string) $row['video'] !== '',
                'active' => (bool) $row['active'],
                'audience' => $this->audienceLabel((string) $row['audience']),
                'view' => $this->viewLabel((string) $row['view']),
                'visible_url' => $this->adminUrl(['m4p_action' => 'visible', 'id_slide' => $id]),
                'delete_url' => $this->adminUrl(['m4p_action' => 'delete', 'id_slide' => $id]),
            ];
            $dialogs[] = $this->slideDialog(new M4pHeroSlide($id), (string) $id, $failed);
        }
        $dialogs[] = $this->slideDialog(new M4pHeroSlide(), self::NEW_SLIDE, $failed);

        $this->context->smarty->assign([
            'm4p_hero' => [
                'rows' => $rows,
                'dialogs' => $dialogs,
                'order_url' => $this->adminUrl(['m4p_action' => 'order']),
                'new_dialog' => self::PAGE_ID . '-slide-' . self::NEW_SLIDE,
            ],
            'm4p_kit_dir' => __DIR__ . '/views/templates/admin/m4p-admin',
        ]);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/slides.tpl');
    }

    /** @return array<string, mixed> */
    private function slideDialog(M4pHeroSlide $slide, string $key, bool $fromPost): array
    {
        $value = function (string $field, $saved) use ($key, $fromPost) {
            return $fromPost ? Tools::getValue($this->fieldName($key, $field), $saved) : $saved;
        };
        $langValue = function (string $field) use ($slide, $key, $fromPost): array {
            $values = [];
            foreach (Language::getIDs(false) as $idLang) {
                $saved = (string) ($slide->{$field}[$idLang] ?? '');
                $values[$idLang] = $fromPost ? (string) Tools::getValue($this->fieldName($key, $field) . '_' . $idLang, $saved) : $saved;
            }

            return $values;
        };
        $text = function (string $field, string $label, string $help = '', string $type = 'ml_text') use ($key, $langValue): array {
            return ['type' => $type, 'name' => $this->fieldName($key, $field), 'label' => $label, 'help' => $help, 'value' => $langValue($field), 'rows' => 3];
        };
        $pathHint = $this->trans('A full address or a path from the shop address, e.g. /new-products.', [], 'Modules.M4pheroslider.Admin');
        $options = function (array $values, callable $label): array {
            return array_map(static function (string $value) use ($label): array {
                return ['value' => $value, 'label' => $label($value)];
            }, $values);
        };
        $image = M4pHeroMedia::imageSources((string) $slide->image);
        $number = $key === self::NEW_SLIDE ? 0 : 1 + (int) array_search((int) $slide->id, $this->shopSlideIds(), true);
        $sizeMb = (int) ($this->uploadLimit() / 1048576);

        return [
            'id' => self::PAGE_ID . '-slide-' . $key,
            'key' => $key,
            'open' => isset($this->slideErrors[$key]),
            'error' => $this->slideErrors[$key] ?? '',
            'title' => $key === self::NEW_SLIDE
                ? $this->trans('New slide', [], 'Modules.M4pheroslider.Admin')
                : $this->trans('Edit slide %number%', ['%number%' => $number], 'Modules.M4pheroslider.Admin'),
            'text_fields' => [
                $text('kicker', $this->trans('Label above the title', [], 'Modules.M4pheroslider.Admin'), $this->trans('One or two words, e.g. "Season".', [], 'Modules.M4pheroslider.Admin')),
                $text('title', $this->trans('Title', [], 'Modules.M4pheroslider.Admin')),
                $text('text', $this->trans('Text', [], 'Modules.M4pheroslider.Admin'), '', 'ml_textarea'),
                $text('cta_text', $this->trans('Main button text', [], 'Modules.M4pheroslider.Admin')),
                $text('cta_url', $this->trans('Main button address', [], 'Modules.M4pheroslider.Admin'), $pathHint),
                $text('cta2_text', $this->trans('Second button text', [], 'Modules.M4pheroslider.Admin'), $this->trans('Optional, an outlined button next to the main one.', [], 'Modules.M4pheroslider.Admin')),
                $text('cta2_url', $this->trans('Second button address', [], 'Modules.M4pheroslider.Admin'), $pathHint),
            ],
            'image' => [
                'name' => $this->fieldName($key, 'image'),
                'thumb' => $image['formats']['webp'][1] ?? $image['src_m'] ?? '',
                'file' => (string) $slide->image,
            ],
            'video' => [
                'name' => $this->fieldName($key, 'video'),
                'poster' => $this->fieldName($key, 'poster'),
                'file' => (string) $slide->video,
                'url' => $slide->video ? M4pHeroMedia::url((string) $slide->video) : '',
                'help' => $this->trans('MP4 or WebM up to %size% MB, landscape 16:9, without sound; a few seconds is enough. The first frame becomes the photo shown until the video loads.', ['%size%' => $sizeMb], 'Modules.M4pheroslider.Admin'),
            ],
            'media_fields' => array_values(array_filter([
                [
                    'type' => 'number', 'name' => $this->fieldName($key, 'max_seconds'), 'min' => 0, 'max' => 600,
                    'value' => $value('max_seconds', (int) $slide->max_seconds ?: ''),
                    'unit' => $this->trans('s', [], 'Modules.M4pheroslider.Admin'),
                    'label' => $this->trans('Longest video time', [], 'Modules.M4pheroslider.Admin'),
                    'help' => $this->trans('Empty: the slide moves on when the video ends. A number: after that many seconds at most.', [], 'Modules.M4pheroslider.Admin'),
                ],
                $slide->video ? [
                    'type' => 'switch', 'name' => $this->fieldName($key, 'remove_video'), 'value' => (bool) $value('remove_video', false),
                    'label' => $this->trans('Remove the video', [], 'Modules.M4pheroslider.Admin'),
                    'help' => $this->trans('The slide keeps its photo.', [], 'Modules.M4pheroslider.Admin'),
                ] : null,
            ])),
            'audience_fields' => [
                [
                    'type' => 'select', 'name' => $this->fieldName($key, 'audience'),
                    'value' => $value('audience', $slide->audience ?: M4pHeroSlide::AUDIENCE_ALL),
                    'label' => $this->trans('Shown to', [], 'Modules.M4pheroslider.Admin'),
                    'options' => $options(M4pHeroSlide::AUDIENCES, [$this, 'audienceLabel']),
                    'help' => $this->trans('E.g. a slide inviting to open an account only for visitors who are not logged in.', [], 'Modules.M4pheroslider.Admin'),
                ],
                [
                    'type' => 'select', 'name' => $this->fieldName($key, 'view'),
                    'value' => $value('view', $slide->view ?: M4pHeroSlide::VIEW_BOTH),
                    'label' => $this->trans('Shop view', [], 'Modules.M4pheroslider.Admin'),
                    'options' => $options(M4pHeroSlide::VIEWS, [$this, 'viewLabel']),
                    'help' => $this->trans('E.g. a slide about net prices only in the company view. Works together with "Shown to".', [], 'Modules.M4pheroslider.Admin'),
                ],
            ],
        ];
    }

    public function audienceLabel(string $audience): string
    {
        switch ($audience) {
            case M4pHeroSlide::AUDIENCE_GUESTS:
                return $this->trans('Visitors not logged in', [], 'Modules.M4pheroslider.Admin');
            case M4pHeroSlide::AUDIENCE_CUSTOMERS:
                return $this->trans('Logged-in customers', [], 'Modules.M4pheroslider.Admin');
            default:
                return $this->trans('Everyone', [], 'Modules.M4pheroslider.Admin');
        }
    }

    public function viewLabel(string $view): string
    {
        switch ($view) {
            case M4pHeroSlide::VIEW_B2B:
                return $this->trans('Company view (B2B)', [], 'Modules.M4pheroslider.Admin');
            case M4pHeroSlide::VIEW_B2C:
                return $this->trans('Consumer view (B2C)', [], 'Modules.M4pheroslider.Admin');
            default:
                return $this->trans('Both views', [], 'Modules.M4pheroslider.Admin');
        }
    }

    // ---- Front office ------------------------------------------------------------------------

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-heroslider', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
        // In the head with defer: the theme may delay bottom scripts until the first interaction.
        $this->context->controller->registerJavascript('m4p-heroslider', $base . 'js/front.js', [
            'position' => 'head', 'priority' => 150, 'attributes' => 'defer', 'version' => (string) filemtime(__DIR__ . '/views/js/front.js'),
        ]);
    }

    /**
     * Preloads the photo of the first slide, the Largest Contentful Paint of the home page. Printed right
     * after the title, ahead of the font and stylesheet requests: on HTTP/1.1 their six connections would
     * otherwise be taken before the photo is asked for.
     */
    public function hookDisplayAfterTitleTag(): string
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return '';
        }
        $first = $this->frontSlides()[0] ?? null;
        $image = $first ? M4pHeroMedia::imageSources((string) $first['image']) : [];
        if ($image === []) {
            return '';
        }
        // The first <source> of the template wins in the browser, so its format is the one to preload.
        $format = (string) array_key_first($image['formats']);
        [$urls, $type] = $format !== ''
            ? [$image['formats'][$format], ' type="image/' . htmlspecialchars($format, ENT_QUOTES) . '"']
            : [[$image['src'], $image['src_m']], ''];

        return '<link rel="preload" as="image" fetchpriority="high"' . $type . ' href="' . htmlspecialchars($urls[1], ENT_QUOTES) . '" media="(max-width: 719px)">' . "\n"
            . '<link rel="preload" as="image" fetchpriority="high"' . $type . ' href="' . htmlspecialchars($urls[0], ENT_QUOTES) . '" media="(min-width: 720px)">' . "\n";
    }

    public function hookDisplayHome(): string
    {
        $slides = [];
        foreach ($this->frontSlides() as $row) {
            if (trim((string) $row['title']) === '') {
                continue;
            }
            $slides[] = [
                'kicker' => (string) $row['kicker'],
                'title' => (string) $row['title'],
                'text' => (string) $row['text'],
                'cta_text' => (string) $row['cta_text'],
                'cta_url' => $this->href((string) $row['cta_url']),
                'cta2_text' => (string) $row['cta2_text'],
                'cta2_url' => $this->href((string) $row['cta2_url']),
                'image' => M4pHeroMedia::imageSources((string) $row['image']),
                'video' => (string) $row['video'] !== '' ? M4pHeroMedia::url((string) $row['video']) : '',
                'max_seconds' => (int) $row['max_seconds'],
            ];
        }
        if ($slides === []) {
            return '';
        }
        $this->context->smarty->assign([
            'm4pHeroSlides' => $slides,
            'm4pHeroPhotoMs' => 1000 * ((int) Configuration::get(self::CONFIG_PHOTO_SECONDS) ?: self::DEFAULT_PHOTO_SECONDS),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/hero.tpl');
    }

    /**
     * Active slides for the current visitor: by audience (everyone, guests or logged-in customers) and by shop view
     * (both, company or consumer).
     *
     * @return array<int, array<string, mixed>>
     */
    private function frontSlides(): array
    {
        $audience = $this->context->customer->isLogged() ? M4pHeroSlide::AUDIENCE_CUSTOMERS : M4pHeroSlide::AUDIENCE_GUESTS;

        return M4pHeroSlide::getSlides((int) $this->context->shop->id, (int) $this->context->language->id, true, $audience, $this->shopView());
    }

    /**
     * b2b or b2c from m4p_core; null without it, so every slide counts as shown in both views.
     */
    private function shopView(): ?string
    {
        if (!Module::isEnabled(self::CORE_MODULE) || !Module::getInstanceByName(self::CORE_MODULE) || !class_exists('M4pCoreShopMode')) {
            return null;
        }

        return M4pCoreShopMode::current($this->context) === M4pCoreShopMode::B2C ? M4pHeroSlide::VIEW_B2C : M4pHeroSlide::VIEW_B2B;
    }

    /**
     * A path from the shop root ("/new-products") gets the current address of the shop, so it survives a move to
     * another domain or folder; a full address is used as entered.
     */
    private function href(string $url): string
    {
        $url = trim($url);
        if ($url === '' || $url[0] !== '/' || substr($url, 0, 2) === '//') {
            return $url;
        }

        return rtrim($this->context->shop->getBaseURL(true), '/') . $url;
    }
}
