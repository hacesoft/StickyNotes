<?php

/**
 * Registrace aplikace Sticky Notes včetně vyhledávání Nextcloudu.
 * Historie: 2026-12-16 / 2.0.35 – přidán globální SearchProvider.
 * Legenda: $context/$oContext objekt Nextcloud bootstrapu (signaturu určuje framework).
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\AppInfo;

use OCA\HcStickyNotes\Dashboard\StickyNotesWidget;
use OCA\HcStickyNotes\Notification\Notifier;
use OCA\HcStickyNotes\Search\NoteSearchProvider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
    public const APP_ID = 'hc_stickynotes';

    public function __construct() {
        parent::__construct(self::APP_ID);
    }

    /**
     * Zaregistruje Dashboard, oznámení a interní globální vyhledávání.
     * @param IRegistrationContext $context Registr Nextcloudu (název vyžaduje veřejné API).
     * @return void Bez zápisu do dat; mění pouze registr poskytovatelů.
     */
    public function register(IRegistrationContext $context): void {
        $context->registerDashboardWidget(StickyNotesWidget::class);
        $context->registerNotifierService(Notifier::class);
        $context->registerSearchProvider(NoteSearchProvider::class);
    }

    public function boot(IBootContext $context): void {
    }
}
