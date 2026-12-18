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

/** The settings page loads its own styles and scripts, so the back office header hook is no longer used. */
function upgrade_module_1_4_0(M4p_Heroslider $module): bool
{
    $module->unregisterHook('displayBackOfficeHeader');

    return true;
}
