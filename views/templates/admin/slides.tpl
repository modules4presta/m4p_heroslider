{**
 * m4p_heroslider
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{if $m4p_hero.rows}
  <div class="m4p-table-wrap" tabindex="0" role="region" aria-label="{l s='Slide list' d='Modules.M4pheroslider.Admin'}">
    <table class="m4p-table m4p-table--stack">
      <thead>
        <tr>
          <th class="m4p-table__handle"><span class="m4p-sr">{l s='Order' d='Modules.M4pheroslider.Admin'}</span></th>
          <th class="m4p-table__thumb">{l s='Photo' d='Modules.M4pheroslider.Admin'}</th>
          <th>{l s='Slide' d='Modules.M4pheroslider.Admin'}</th>
          <th>{l s='Audience' d='Modules.M4pheroslider.Admin'}</th>
          <th>{l s='Type' d='Modules.M4pheroslider.Admin'}</th>
          <th>{l s='Visible' d='Modules.M4pheroslider.Admin'}</th>
          <th class="m4p-table__actions"><span class="m4p-sr">{l s='Actions' d='Modules.M4pheroslider.Admin'}</span></th>
        </tr>
      </thead>
      <tbody data-m4p-sortable data-m4p-url="{$m4p_hero.order_url|escape:'html':'UTF-8'}">
        {foreach $m4p_hero.rows as $row}
          <tr data-id="{$row.id|intval}"{if !$row.active} class="is-hidden-item"{/if}>
            <td class="m4p-table__handle"><button type="button" class="m4p-handle" aria-label="{l s='Order of slide %number%: move with the up and down arrow keys' sprintf=['%number%' => $row.number] d='Modules.M4pheroslider.Admin'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-grip-vertical"/></svg></button></td>
            <td class="m4p-table__thumb">{if $row.thumb}<img class="m4p-item__thumb" src="{$row.thumb|escape:'html':'UTF-8'}" alt="" width="64" height="40" loading="lazy">{else}<span class="m4p-item__thumb"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-image"/></svg></span>{/if}</td>
            <td>
              <span class="m4p-item__title">{$row.title|escape:'html':'UTF-8'}</span>
              {if $row.kicker}<span class="m4p-item__sub">{$row.kicker|escape:'html':'UTF-8'}</span>{/if}
              <span class="m4p-status m4p-status--warning m4p-hero__pending" data-m4p-changes-of="{$row.dialog|escape:'html':'UTF-8'}" hidden>{l s='Unsaved changes' d='Modules.M4pheroslider.Admin'}</span>
            </td>
            <td><span class="m4p-hero__line">{$row.audience|escape:'html':'UTF-8'}</span><span class="m4p-item__sub">{$row.view|escape:'html':'UTF-8'}</span></td>
            <td><span class="m4p-status">{if $row.video}{l s='Video' d='Modules.M4pheroslider.Admin'}{else}{l s='Photo' d='Modules.M4pheroslider.Admin'}{/if}</span></td>
            <td>
              <label class="m4p-switch"><input class="m4p-switch__input" type="checkbox" role="switch"{if $row.active} checked{/if}
                data-m4p-instant="{$row.visible_url|escape:'html':'UTF-8'}"
                data-m4p-done-on="{l s='The slide is visible.' d='Modules.M4pheroslider.Admin'}"
                data-m4p-done-off="{l s='The slide is hidden.' d='Modules.M4pheroslider.Admin'}"
                aria-label="{l s='Visible: %title%' sprintf=['%title%' => $row.title] d='Modules.M4pheroslider.Admin'}"><span class="m4p-switch__text" aria-hidden="true"><span class="m4p-switch__on">{l s='Yes' d='Modules.M4pheroslider.Admin'}</span><span class="m4p-switch__off">{l s='No' d='Modules.M4pheroslider.Admin'}</span></span></label>
            </td>
            <td class="m4p-table__actions">
              <button type="button" class="m4p-btn m4p-btn--sm" data-m4p-modal-open="{$row.dialog|escape:'html':'UTF-8'}" aria-label="{l s='Edit: %title%' sprintf=['%title%' => $row.title] d='Modules.M4pheroslider.Admin'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-pencil"/></svg> {l s='Edit' d='Modules.M4pheroslider.Admin'}</button>
              <span class="m4p-dropdown">
                <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" aria-label="{l s='More actions: %title%' sprintf=['%title%' => $row.title] d='Modules.M4pheroslider.Admin'}" aria-haspopup="true" aria-expanded="false"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-ellipsis"/></svg></button>
                <ul class="m4p-menu" role="menu">
                  <li role="none"><button type="button" role="menuitem" class="m4p-menu__item m4p-menu__item--danger"
                    data-m4p-delete="{$row.delete_url|escape:'html':'UTF-8'}"
                    data-m4p-delete-also="{$row.dialog|escape:'html':'UTF-8'}"
                    data-m4p-confirm="{l s='Delete the slide "%title%"? Its photo and video are deleted too.' sprintf=['%title%' => $row.title] d='Modules.M4pheroslider.Admin'}"
                    data-m4p-confirm-ok="{l s='Delete' d='Modules.M4pheroslider.Admin'}"
                    data-m4p-done="{l s='Slide deleted.' d='Modules.M4pheroslider.Admin'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-trash-2"/></svg> {l s='Delete the slide' d='Modules.M4pheroslider.Admin'}</button></li>
                </ul>
              </span>
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  </div>
{else}
  <div class="m4p-empty">
    <span class="m4p-empty__icon"><svg class="m4p-icon m4p-icon--lg" aria-hidden="true" focusable="false"><use href="#m4pi-image"/></svg></span>
    <p class="m4p-empty__title">{l s='No slides yet' d='Modules.M4pheroslider.Admin'}</p>
    <p class="m4p-empty__text">{l s='Without slides the home page shows no slider. Add the first slide with a photo or a video.' d='Modules.M4pheroslider.Admin'}</p>
  </div>
{/if}

{foreach $m4p_hero.dialogs as $dialog}
  <dialog class="m4p-modal m4p-modal--form" id="{$dialog.id|escape:'html':'UTF-8'}" aria-labelledby="{$dialog.id|escape:'html':'UTF-8'}-title"{if $dialog.open} data-m4p-open{/if}>
    <div class="m4p-modal__head">
      <h3 class="m4p-modal__title" id="{$dialog.id|escape:'html':'UTF-8'}-title">{$dialog.title|escape:'html':'UTF-8'}</h3>
      <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon m4p-btn--text" aria-label="{l s='Close' d='Modules.M4pheroslider.Admin'}" data-m4p-modal-close><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-x"/></svg></button>
    </div>
    <div class="m4p-modal__body">
      {if $dialog.error}
        <div class="m4p-alert m4p-alert--danger m4p-hero__error" role="alert">
          <svg class="m4p-icon m4p-icon--lg m4p-alert__icon" aria-hidden="true" focusable="false"><use href="#m4pi-circle-alert"/></svg>
          <div class="m4p-alert__body"><p class="m4p-alert__text">{$dialog.error|escape:'html':'UTF-8'}</p></div>
        </div>
      {/if}
      {foreach $dialog.text_fields as $field}
        {include file="`$m4p_kit_dir`/field.tpl" field=$field page=$m4p_page layout='fields'}
      {/foreach}

      <div class="m4p-field" data-m4p-field>
        <span class="m4p-label" id="{$dialog.id|escape:'html':'UTF-8'}-image-label">{l s='Photo' d='Modules.M4pheroslider.Admin'}</span>
        <div class="m4p-upload{if !$dialog.image.thumb} m4p-upload--empty{/if}">
          <div class="m4p-upload__thumb">{if $dialog.image.thumb}<img src="{$dialog.image.thumb|escape:'html':'UTF-8'}" alt="" loading="lazy">{else}<svg class="m4p-icon m4p-icon--lg" aria-hidden="true" focusable="false"><use href="#m4pi-image"/></svg>{/if}</div>
          <div class="m4p-upload__meta">
            <span class="m4p-upload__name">{if $dialog.image.file}{l s='Current photo' d='Modules.M4pheroslider.Admin'}{else}{l s='No photo' d='Modules.M4pheroslider.Admin'}{/if}</span>
            <span class="m4p-upload__info">{if !$dialog.image.file && $dialog.video.file}{l s='The first frame of the video is shown' d='Modules.M4pheroslider.Admin'}{/if}</span>
          </div>
          <div class="m4p-upload__actions">
            <label class="m4p-btn m4p-btn--sm"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-upload"/></svg> {if $dialog.image.file}{l s='Change' d='Modules.M4pheroslider.Admin'}{else}{l s='Choose a file' d='Modules.M4pheroslider.Admin'}{/if}<input class="m4p-sr" type="file" name="{$dialog.image.name|escape:'html':'UTF-8'}" accept="image/jpeg,image/png,image/webp" aria-labelledby="{$dialog.id|escape:'html':'UTF-8'}-image-label" aria-describedby="{$dialog.id|escape:'html':'UTF-8'}-image-help"></label>
          </div>
        </div>
        <p class="m4p-help" id="{$dialog.id|escape:'html':'UTF-8'}-image-help">{l s='JPG, PNG or WEBP up to 8 MB, landscape 16:9 or wider. Keep the subject on the right – the text sits on the left. With a video, a photo chosen here replaces the first frame.' d='Modules.M4pheroslider.Admin'}</p>
      </div>

      <div class="m4p-field" data-m4p-field>
        <span class="m4p-label" id="{$dialog.id|escape:'html':'UTF-8'}-video-label">{l s='Video' d='Modules.M4pheroslider.Admin'}</span>
        <div class="m4p-upload{if !$dialog.video.file} m4p-upload--empty{/if}">
          <div class="m4p-upload__thumb">{if $dialog.video.url}<video src="{$dialog.video.url|escape:'html':'UTF-8'}#t=0.05" muted playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>{else}<svg class="m4p-icon m4p-icon--lg" aria-hidden="true" focusable="false"><use href="#m4pi-video"/></svg>{/if}</div>
          <div class="m4p-upload__meta">
            <span class="m4p-upload__name">{if $dialog.video.file}{l s='Current video' d='Modules.M4pheroslider.Admin'}{else}{l s='No video' d='Modules.M4pheroslider.Admin'}{/if}</span>
            <span class="m4p-upload__info">{if $dialog.video.url}<a class="m4p-link" href="{$dialog.video.url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{l s='Play' d='Modules.M4pheroslider.Admin'}</a>{/if}</span>
          </div>
          <div class="m4p-upload__actions">
            <label class="m4p-btn m4p-btn--sm"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-upload"/></svg> {if $dialog.video.file}{l s='Change' d='Modules.M4pheroslider.Admin'}{else}{l s='Choose a file' d='Modules.M4pheroslider.Admin'}{/if}<input class="m4p-sr" type="file" name="{$dialog.video.name|escape:'html':'UTF-8'}" accept="video/mp4,video/webm" data-m4p-hero-poster="{$dialog.video.poster|escape:'html':'UTF-8'}" aria-labelledby="{$dialog.id|escape:'html':'UTF-8'}-video-label" aria-describedby="{$dialog.id|escape:'html':'UTF-8'}-video-help"></label>
          </div>
        </div>
        <p class="m4p-help" id="{$dialog.id|escape:'html':'UTF-8'}-video-help">{$dialog.video.help|escape:'html':'UTF-8'}</p>
      </div>

      {foreach $dialog.media_fields as $field}
        {include file="`$m4p_kit_dir`/field.tpl" field=$field page=$m4p_page layout='fields'}
      {/foreach}
      {foreach $dialog.audience_fields as $field}
        {include file="`$m4p_kit_dir`/field.tpl" field=$field page=$m4p_page layout='fields'}
      {/foreach}
    </div>
    <div class="m4p-modal__foot">
      <p class="m4p-modal__note">{l s='Changes are saved with the button at the bottom of the page.' d='Modules.M4pheroslider.Admin'}</p>
      <button type="button" class="m4p-btn m4p-btn--primary" data-m4p-modal-close>{l s='Done' d='Modules.M4pheroslider.Admin'}</button>
    </div>
  </dialog>
{/foreach}
