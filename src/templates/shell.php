<?php /* 2026-12-17 / 2.0.41 – Samostatné nástroje. $l lokalizace. */ ?>
<?php
/* 2026-12-17 / 2.0.40 – Společné uložení a aktivní lístečky. Legenda: o objekt, a pole, n číslo, s text, b příznak. */ /* 2026-12-16 / 2.0.38 – Šablony, dávky a četnost úkolu. $l lokalizace. */
/* 2026-12-16 / 2.0.37 – Nastavení uchování koše. $l lokalizace. */
/* 2026-12-16 / 2.0.36 – Filtry umístění. $l lokalizace. */
/** @var array $_ */ ?>
<div id="sn-error" class="sn-error" hidden></div>
<input id="sn-import-file" type="file" accept=".json,application/json" hidden>
<div id="sn-app-shell">
<div class="sn-toolbar">
        <div class="sn-heading-wrap">
            <div class="sn-brand">
                <span class="sn-brand-icon" aria-hidden="true"></span>
                <div class="sn-brand-copy">
                    <div class="sn-title-row"><h2><?php p($l->t('Sticky Notes')); ?></h2></div>
                    <small id="sn-app-version" class="sn-app-version"></small>
                </div>
            </div>
            <div id="sn-stats" class="sn-stats"><span>🗒 <strong id="sn-stat-total">0</strong> <?php p($l->t('Total')); ?></span><span>● <strong id="sn-stat-active">0</strong> <?php p($l->t('Active')); ?></span><span>✓ <strong id="sn-stat-done">0</strong> <?php p($l->t('Completed')); ?></span></div>
        </div>
        <div id="sn-toolbar-actions" class="sn-toolbar-actions"></div>
    </div>
    <details id="sn-category-tree" class="sn-category-tree" open>
        <summary><?php p($l->t('Categories')); ?></summary>
        <div id="sn-category-filters" class="sn-category-filters" role="group" aria-label="<?php p($l->t('Categories')); ?>"></div>
    </details>
    <details id="sn-filter-tree" class="sn-filter-tree" open>
        <summary><?php p($l->t('Filters')); ?></summary>
        <div class="sn-filters" role="group" aria-label="<?php p($l->t('Filters')); ?>"><button type="button" data-filter="all" class="active"><?php p($l->t('All active notes')); ?></button><button type="button" data-filter="mine"><?php p($l->t('My notes')); ?></button><button type="button" data-filter="assigned"><?php p($l->t('Assigned to me')); ?></button><button type="button" data-filter="shared"><?php p($l->t('Shared')); ?></button><button type="button" data-filter="done"><?php p($l->t('Done')); ?></button>
        <button type="button" data-filter="templates"><?php p($l->t('Templates')); ?></button>
        <button type="button" data-filter="archive"><?php p($l->t('Archive')); ?></button>
        <button type="button" data-filter="trash"><?php p($l->t('Trash')); ?></button>
    <select id="sn-sort" class="sn-sort"><option value="manual"><?php p($l->t('Manual order')); ?></option><option value="category"><?php p($l->t('By category')); ?></option><option value="newest"><?php p($l->t('Newest first')); ?></option><option value="oldest"><?php p($l->t('Oldest first')); ?></option></select>
    <select id="sn-page-size" class="sn-page-size"><option value="0"><?php p($l->t('No pagination')); ?></option><option value="12">12</option><option value="24">24</option><option value="36">36</option><option value="48">48</option><option value="72">72</option></select><input id="sn-search" type="search" placeholder="<?php p($l->t('Search notes…')); ?>"></div>
    </details>
    <details id="sn-tools-tree" class="sn-filter-tree" open>
        <summary><?php p($l->t('Tools')); ?></summary>
        <div class="sn-filters" role="group" aria-label="<?php p($l->t('Tools')); ?>">
            <button type="button" id="sn-bulk" disabled><?php p($l->t('Bulk actions')); ?></button>
            <button type="button" id="sn-import"><?php p($l->t('Import JSON')); ?></button>
            <button type="button" id="sn-export" disabled><?php p($l->t('Export JSON')); ?></button>
        </div>
    </details>
    <div id="sn-retention-info"  role="status" hidden></div>
    <div id="sn-board" class="sn-board"></div><div id="sn-empty" class="sn-empty" hidden><?php p($l->t('No sticky notes yet.')); ?></div>
    <div id="sn-pagination" class="sn-pagination" hidden><button id="sn-page-first" type="button">«</button><button id="sn-page-prev" type="button">‹</button><span id="sn-page-info"></span><button id="sn-page-next" type="button">›</button><button id="sn-page-last" type="button">»</button></div>

<div id="sn-note-overlay" class="sn-overlay" hidden aria-hidden="true"><div class="sn-modal sn-note-modal" role="dialog" aria-modal="true">
<div class="sn-dialog-title"><strong><?php p($l->t('Sticky note')); ?></strong><small id="sn-created" hidden></small><button id="sn-note-x" type="button" class="sn-dialog-close" aria-label="<?php p($l->t('Close')); ?>" title="<?php p($l->t('Close')); ?>">×</button></div>
<div class="sn-rich-toolbar" role="toolbar"><button type="button" data-cmd="undo" title="<?php p($l->t('Undo')); ?>">↶</button><button type="button" data-cmd="redo" title="<?php p($l->t('Redo')); ?>">↷</button><select id="sn-block-format"><option value="p"><?php p($l->t('Normal text')); ?></option><option value="h1">H1</option><option value="h2">H2</option><option value="h3">H3</option><option value="blockquote"><?php p($l->t('Quote')); ?></option><option value="pre"><?php p($l->t('Code')); ?></option></select><button type="button" data-cmd="bold" title="<?php p($l->t('Bold')); ?>"><strong>B</strong></button><button type="button" data-cmd="italic" title="<?php p($l->t('Italic')); ?>"><em>I</em></button><button type="button" data-cmd="underline" title="<?php p($l->t('Underline')); ?>"><u>U</u></button><button type="button" data-cmd="strikeThrough" title="<?php p($l->t('Strikethrough')); ?>"><s>S</s></button><button type="button" data-cmd="justifyLeft" title="<?php p($l->t('Align left')); ?>">≡</button><button type="button" data-cmd="justifyCenter" title="<?php p($l->t('Align center')); ?>">≣</button><button type="button" data-cmd="justifyRight" title="<?php p($l->t('Align right')); ?>">≡</button><button type="button" data-cmd="insertUnorderedList" title="<?php p($l->t('Bulleted list')); ?>">• ≡</button><button type="button" data-cmd="insertOrderedList" title="<?php p($l->t('Numbered list')); ?>">1. ≡</button><button id="sn-insert-link" type="button" title="<?php p($l->t('Insert link')); ?>">🔗</button><button id="sn-remove-link" type="button" title="<?php p($l->t('Remove link')); ?>">⛓</button><button id="sn-insert-table" type="button" title="<?php p($l->t('Insert table')); ?>">▦</button><button id="sn-insert-check" type="button" title="<?php p($l->t('Checklist item')); ?>">☐</button><button id="sn-insert-emoji" type="button" title="<?php p($l->t('Insert emoji')); ?>">☺</button></div>
<div id="sn-emoji-picker" class="sn-emoji-picker" hidden aria-hidden="true">
    <div class="sn-emoji-picker-head">
        <input id="sn-emoji-search" type="search" autocomplete="off" placeholder="<?php p($l->t('Search emoji…')); ?>">
        <button id="sn-emoji-close" type="button" class="sn-emoji-close" title="<?php p($l->t('Close')); ?>">×</button>
    </div>
    <div id="sn-emoji-tabs" class="sn-emoji-tabs" role="tablist"></div>
    <div id="sn-emoji-grid" class="sn-emoji-grid"></div>
</div>
<div id="sn-note-paper" class="sn-note-paper"><div id="sn-rich-title" class="sn-rich-title" contenteditable="true" data-placeholder="<?php p($l->t('Title')); ?>"></div><div class="sn-title-separator"></div><div id="sn-rich-body" class="sn-rich-body" contenteditable="true" data-placeholder="<?php p($l->t('Write a note…')); ?>"></div><input id="sn-id" type="hidden"><input id="sn-title" type="hidden"><textarea id="sn-content" hidden></textarea></div>
<div class="sn-editor-options"><input id="sn-color" type="hidden" value="#4f86f7"><div class="sn-row"><label><?php p($l->t('Category')); ?><select id="sn-category"></select></label><label><?php p($l->t('Type')); ?><select id="sn-type"><option value="note"><?php p($l->t('Note')); ?></option><option value="task"><?php p($l->t('Task')); ?></option><option value="daily"><?php p($l->t('Daily task')); ?></option><option value="weekly"><?php p($l->t('Weekly task')); ?></option><option value="monthly"><?php p($l->t('Monthly task')); ?></option><option value="yearly"><?php p($l->t('Yearly task')); ?></option></select></label><label><?php p($l->t('Priority')); ?><select id="sn-priority"><option value="normal"><?php p($l->t('Normal')); ?></option><option value="important"><?php p($l->t('Important')); ?></option></select></label></div>
<div class="sn-row"><label class="sn-assignee-label"><?php p($l->t('Assign to')); ?><div class="sn-assignee-picker"><input id="sn-assigned-search" type="search" autocomplete="off" data-lpignore="true" placeholder="<?php p($l->t('Choose user or group')); ?>"><input id="sn-assigned" type="hidden"><div id="sn-assigned-results" class="sn-picker-results" hidden></div><div id="sn-assigned-selected" class="sn-assigned-selected" hidden></div></div></label><label><?php p($l->t('Due date')); ?><input id="sn-due" type="datetime-local"></label></div></div>
<div id="sn-note-conflict" class="sn-error" role="alert" aria-live="assertive" hidden></div><div class="sn-dialog-actions"><button id="sn-note-cancel" type="button"><?php p($l->t('Cancel')); ?></button><button id="sn-save" type="button" class="primary"><?php p($l->t('Save')); ?></button></div></div></div>

<div id="sn-share-overlay" class="sn-overlay" hidden aria-hidden="true"><div class="sn-modal" role="dialog" aria-modal="true"><div class="sn-dialog-title"><strong><?php p($l->t('Share sticky note')); ?></strong><button id="sn-share-x" type="button" aria-label="<?php p($l->t('Close')); ?>" title="<?php p($l->t('Close')); ?>">×</button></div><label><?php p($l->t('User or group')); ?><input id="sn-share-search"></label><div id="sn-share-results"></div><label><?php p($l->t('Permission')); ?><select id="sn-share-permission"><option value="view"><?php p($l->t('View only')); ?></option><option value="edit"><?php p($l->t('Can edit')); ?></option></select></label><div id="sn-current-shares"></div><div class="sn-dialog-actions"><button id="sn-share-close" type="button"><?php p($l->t('Close')); ?></button></div></div></div>

<div id="sn-settings-overlay" class="sn-overlay" hidden aria-hidden="true"><div class="sn-modal sn-settings-panel" role="dialog" aria-modal="true">
<div class="sn-settings-head sn-settings-drag-handle"><div class="sn-dialog-title"><strong>⚙ <?php p($l->t('Application settings')); ?></strong></div><button id="sn-settings-x" type="button" aria-label="<?php p($l->t('Close')); ?>" title="<?php p($l->t('Close')); ?>">×</button></div>
<div class="sn-settings-toolbar"><label class="sn-help-toggle"><input id="sn-help-mode" type="checkbox"><span><?php p($l->t('Show detailed help')); ?></span></label></div>
<div class="sn-settings-tabs" role="tablist" aria-label="<?php p($l->t('Application settings')); ?>">
    <button type="button" data-sn-settings-tab="widget" aria-selected="false" hidden><?php p($l->t('Widget settings')); ?></button>
    <button type="button" class="active" data-sn-settings-tab="layout" aria-selected="true"><?php p($l->t('Application layout')); ?></button>
    <button type="button" data-sn-settings-tab="notifications" aria-selected="false"><?php p($l->t('Notifications')); ?></button>
    <button type="button" data-sn-settings-tab="security" aria-selected="false" hidden><?php p($l->t('Access and visibility')); ?></button>
    <button type="button" data-sn-settings-tab="about" aria-selected="false"><?php p($l->t('About')); ?></button>
</div>
<div class="sn-settings-tab-panels">

<section class="sn-settings-tab-panel" data-sn-settings-panel="widget" hidden><div class="sn-settings-card"><h3><?php p($l->t('Widget settings')); ?></h3><p class="sn-section-description"><?php p($l->t('Dashboard layout is set by Nextcloud administrators for all users.')); ?></p><div class="sn-settings-grid"><label><?php p($l->t('Widget columns')); ?><select id="sn-widget-columns"><option>1</option><option>2</option><option>3</option><option>4</option></select><small class="sn-help"><?php p($l->t('Number of notes side by side in the Dashboard widget.')); ?></small></label><label><?php p($l->t('Widget rows')); ?><select id="sn-widget-rows"><option>1</option><option>2</option><option>3</option><option>4</option><option>5</option><option>6</option></select><small class="sn-help"><?php p($l->t('Maximum number of note rows in the Dashboard widget.')); ?></small></label></div></div></section>
<section class="sn-settings-tab-panel active" data-sn-settings-panel="layout"><div class="sn-settings-card"><h3><?php p($l->t('Application layout')); ?></h3><div class="sn-settings-grid"><label><?php p($l->t('Notes per page')); ?><select id="sn-settings-page-size"><option value="0"><?php p($l->t('No pagination')); ?></option><option>12</option><option>24</option><option>36</option><option>48</option><option>72</option></select><small class="sn-help"><?php p($l->t('Controls pagination on the main page.')); ?></small></label><label><?php p($l->t('Page width')); ?><select id="sn-layout-width"><option value="full"><?php p($l->t('Full width')); ?></option><option value="centered"><?php p($l->t('Centered')); ?></option></select><small class="sn-help"><?php p($l->t('Choose full-width or centered note board.')); ?></small></label><label class="sn-check-setting"><input id="sn-random-tilt" type="checkbox"><span><?php p($l->t('Natural random tilt')); ?></span><small class="sn-help"><?php p($l->t('Notes keep a small stable random rotation.')); ?></small></label><label class="sn-check-setting"><input id="sn-note-shadow" type="checkbox"><span><?php p($l->t('Sticky note shadow')); ?></span><small class="sn-help"><?php p($l->t('Adds a subtle paper shadow.')); ?></small></label>
<label class="sn-check-setting"><input id="sn-show-assignees" type="checkbox"><span><?php p($l->t('Show assigned users and groups')); ?></span></label>
<label class="sn-check-setting"><input id="sn-show-categories" type="checkbox"><span><?php p($l->t('Show categories on notes')); ?></span></label>
<label class="sn-check-setting"><input id="sn-show-due-dates" type="checkbox"><span><?php p($l->t('Show due dates on notes')); ?></span></label>
<label class="sn-check-setting"><input id="sn-show-counts" type="checkbox"><span><?php p($l->t('Show counts in the menu')); ?></span></label>
</div></div></section>
<section class="sn-settings-tab-panel" data-sn-settings-panel="notifications" hidden>
    <div class="sn-settings-card"><h3><?php p($l->t('Notifications')); ?></h3><p class="sn-section-description"><?php p($l->t('Choose how and when you personally want to receive Sticky Notes notifications.')); ?></p>
    <div class="sn-notification-channels"><label class="sn-check-setting sn-nextcloud-visibility"><input id="sn-notify-nextcloud" type="checkbox"><span><?php p($l->t('Nextcloud notifications')); ?></span></label><label class="sn-check-setting sn-ntfy-visibility"><input id="sn-notify-ntfy" type="checkbox"><span><?php p($l->t('ntfy notifications')); ?></span></label></div>
    <p class="sn-ntfy-privacy sn-ntfy-visibility"><?php p($l->t('ntfy is an event-only channel. Sticky Notes sends only the note or task title, event type and a link back to Nextcloud. Note content and user identities are not sent.')); ?></p>
    <details id="sn-ntfy-settings" class="sn-ntfy-settings sn-ntfy-visibility"><summary><?php p($l->t('ntfy server')); ?></summary><div class="sn-settings-grid"><label><?php p($l->t('ntfy server')); ?><input id="sn-ntfy-server" type="url" placeholder="https://ntfy.sh"></label><label><?php p($l->t('ntfy topic')); ?><input id="sn-ntfy-topic" type="text" autocomplete="off" placeholder="my-private-topic"></label><label><?php p($l->t('Access token')); ?><input id="sn-ntfy-token" type="password" autocomplete="new-password" placeholder="<?php p($l->t('Leave empty to keep current token')); ?>"></label></div><label class="sn-check-setting sn-clear-token"><input id="sn-ntfy-clear-token" type="checkbox"><span><?php p($l->t('Clear saved access token')); ?></span></label><div class="sn-inline-actions"><button id="sn-test-ntfy" type="button"><?php p($l->t('Send test notification')); ?></button><span id="sn-ntfy-test-status" class="sn-test-status"></span></div></details>
    </div>
    <div class="sn-settings-card sn-notification-events-card"><h4><?php p($l->t('Notify me when')); ?></h4><div class="sn-event-grid"><label><input id="sn-event-assigned-user" type="checkbox"><span><?php p($l->t('A note or task is assigned directly to me')); ?></span></label><label><input id="sn-event-assigned-group" type="checkbox"><span><?php p($l->t('A note or task is assigned to one of my groups')); ?></span></label><label><input id="sn-event-shared" type="checkbox"><span><?php p($l->t('A sticky note is shared with me')); ?></span></label><label><input id="sn-event-completed" type="checkbox"><span><?php p($l->t('Someone completes a task I created')); ?></span></label><label><input id="sn-event-reopened" type="checkbox"><span><?php p($l->t('Someone reopens a task I created')); ?></span></label><label><input id="sn-event-due24" type="checkbox"><span><?php p($l->t('A task is due within 24 hours')); ?></span></label><label><input id="sn-event-due1" type="checkbox"><span><?php p($l->t('A task is due within 1 hour')); ?></span></label><label><input id="sn-event-duenow" type="checkbox"><span><?php p($l->t('A task reaches its due time')); ?></span></label></div><small class="sn-help"><?php p($l->t('Due-time notifications require Nextcloud background jobs (cron) to run regularly.')); ?></small></div>
</section>
<section class="sn-settings-tab-panel" data-sn-settings-panel="security" hidden>
    <div class="sn-settings-card sn-security-card">
        <h3><?php p($l->t('Access and visibility')); ?></h3>
        <p class="sn-section-description"><?php p($l->t('Choose which settings ordinary users can see. Administrator permissions and saved personal settings are preserved.')); ?></p>
        <div class="sn-security-choices">
            <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-widget"><span><?php p($l->t('Widget settings')); ?></span></label>
            <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-layout"><span><?php p($l->t('Application layout')); ?></span></label>
            <div class="sn-security-notifications">
                <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-notifications"><strong><?php p($l->t('Notifications')); ?></strong></label>
                <div class="sn-security-children">
                    <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-nextcloud"><span><?php p($l->t('Nextcloud notifications')); ?></span></label>
                    <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-ntfy"><span><?php p($l->t('ntfy notifications')); ?></span></label>
                </div>
            </div>
            <label class="sn-security-checkbox"><input type="checkbox" id="sn-security-about"><span><?php p($l->t('Restrict About to administrators')); ?></span></label>
        </div>
        <p class="sn-section-description"><?php p($l->t('About restriction applies only to Sticky Notes. Other Hacesoft apps keep their own settings.')); ?></p>
        <p class="sn-section-description"><?php p($l->t('A visible widget tab remains read-only for ordinary users.')); ?></p>
        <div id="sn-security-status" role="status" aria-live="polite"></div>
    </div>
    <div class="sn-settings-card">
        <h3><?php p($l->t('Trash')); ?></h3>
        <label><?php p($l->t('Retention in days (all users)')); ?>
            <select id="sn-trash-days">
                <option value="0"><?php p($l->t('Never delete automatically')); ?></option>
                <option value="30">30</option>
                <option value="60">60</option>
                <option value="90">90</option>
            </select>
        </label>
        <span id="sn-trash-status" role="status"></span>
    </div>
</section>
<section class="sn-settings-tab-panel" data-sn-settings-panel="about" hidden>
    <div class="sn-settings-card sn-about-card"><div id="sn-core-about"></div></div>
</section>
</div>
<div hidden><input id="sn-base-color" type="color" value="#fff59d"><select id="sn-marker-mode"><option value="header">header</option></select><input id="sn-marker-size" type="range" value="7"><div id="sn-style-preview"></div></div><div class="sn-dialog-actions sn-settings-actions"><small id="sn-save-info" role="status"><?php p($l->t('The × button saves all tabs and closes settings.')); ?></small></div></div></div>

<div id="sn-style-overlay" class="sn-overlay" hidden aria-hidden="true"><div class="sn-modal sn-style-panel" role="dialog" aria-modal="true"><div class="sn-dialog-title"><strong>🎨 <?php p($l->t('Sticky note styles and categories')); ?></strong><button id="sn-style-x" type="button" aria-label="<?php p($l->t('Close')); ?>" title="<?php p($l->t('Close')); ?>">×</button></div><div class="sn-section-head"><div><h3><?php p($l->t('Categories and styles')); ?></h3><p class="sn-section-description"><?php p($l->t('A category is also a visual template for its notes.')); ?></p></div><button id="sn-add-category" type="button"><?php p($l->t('New category')); ?></button></div>
<div id="sn-category-editor" class="sn-category-editor" hidden><input id="sn-cat-id" type="hidden"><div class="sn-category-editor-surface"><div class="sn-category-fields"><label><?php p($l->t('Name')); ?><input id="sn-cat-name" type="search" autocomplete="off" aria-autocomplete="list" aria-controls="sn-cat-name-suggestions" aria-expanded="false"></label><label><?php p($l->t('Category color')); ?><input id="sn-cat-color" type="color" value="#4f86f7"></label><label><?php p($l->t('Icon')); ?><input id="sn-cat-icon" type="hidden" value="📝"><button id="sn-icon-current" type="button" aria-haspopup="true" aria-controls="sn-icon-picker" aria-expanded="false">📝</button></label><label><?php p($l->t('Marker type')); ?><select id="sn-cat-marker-mode"><option value="inherit"><?php p($l->t('Use global setting')); ?></option><option value="header"><?php p($l->t('Colored header')); ?></option><option value="left"><?php p($l->t('Left stripe')); ?></option><option value="right"><?php p($l->t('Right stripe')); ?></option><option value="top"><?php p($l->t('Top stripe')); ?></option><option value="bottom"><?php p($l->t('Bottom stripe')); ?></option><option value="border"><?php p($l->t('Colored border')); ?></option><option value="corner"><?php p($l->t('Colored corner')); ?></option><option value="badge"><?php p($l->t('Colored badge')); ?></option><option value="full"><?php p($l->t('Whole note')); ?></option></select></label><label><?php p($l->t('Note background')); ?><input id="sn-cat-background" type="color" value="#fff59d"></label><label><?php p($l->t('Paper type')); ?><select id="sn-cat-paper-type"><option value="plain"><?php p($l->t('Plain paper')); ?></option><option value="lined"><?php p($l->t('Lined paper')); ?></option><option value="grid"><?php p($l->t('Squared paper')); ?></option><option value="dotted"><?php p($l->t('Dotted paper')); ?></option></select></label><label><?php p($l->t('Marker color')); ?><input id="sn-cat-marker-color" type="color" value="#4f86f7"></label></div><div id="sn-icon-picker" class="sn-icon-picker" role="group" aria-label="<?php p($l->t('Icon')); ?>" hidden></div><div><strong><?php p($l->t('Live preview')); ?></strong><div id="sn-category-live-preview" class="sn-category-live-preview"><div id="sn-category-live-category">📝 <?php p($l->t('Category')); ?></div><h3><?php p($l->t('Example note')); ?></h3><p><?php p($l->t('This is how the final sticky note will look.')); ?></p></div></div></div><div class="sn-category-editor-footer"><label id="sn-cat-system-wrap" hidden class="sn-system-category"><span class="sn-system-category-main"><input id="sn-cat-system" type="checkbox"><strong><?php p($l->t('System category')); ?></strong></span><small><?php p($l->t('Visible to all users and editable only by administrators.')); ?></small></label><div class="sn-inline-actions"><button id="sn-cancel-category" type="button"><?php p($l->t('Cancel')); ?></button><button id="sn-save-category" type="button" class="primary"><?php p($l->t('Save category')); ?></button></div></div></div><div id="sn-categories-list"></div><div class="sn-dialog-actions"><button id="sn-style-close" type="button"><?php p($l->t('Close')); ?></button></div></div></div>
    
</div><!-- #sn-app-shell -->
