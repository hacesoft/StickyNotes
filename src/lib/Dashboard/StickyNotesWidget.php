<?php

/**
 * 2026-12-03 / 2.0.31: stable CSS and Dashboard JS names via native Nextcloud asset loader.
 * Hungarian notation: l10n = localization service, url = URL generator.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Dashboard;

use OCA\HcStickyNotes\AppInfo\Application;
use OCP\Dashboard\IWidget;
use OCP\IURLGenerator;
use OCP\IL10N;
use OCP\Util;

class StickyNotesWidget implements IWidget {
    public function __construct(private IL10N $l10n, private IURLGenerator $url) {}
    public function getId(): string { return 'hc_stickynotes'; }
    public function getTitle(): string { return $this->l10n->t('Sticky Notes'); }
    public function getOrder(): int { return 10; }
    public function getIconClass(): string { return 'icon-sticky-notes'; }
    public function getUrl(): ?string { return $this->url->linkToRouteAbsolute('hc_stickynotes.page.index'); }
    public function load(): void {
        Util::addStyle(Application::APP_ID, 'style');
        Util::addScript(Application::APP_ID, 'dashboard');
    }
}
