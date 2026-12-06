<?php
/**
 * Hacesoft Sticky Notes — Nextcloud 35 page controller.
 * Historie změn:
 * 2026-12-03 / 2.0.31: stable app.js URL; Core Guard adds the installed app version as ?v=.
 * 2026-11-27 / 2.0.15: oprava DI OCP\App\IAppManager (původní OCP\IAppManager neexistuje).
 * Legenda maďarské notace: o = objekt/služba, s = řetězec, a = asociativní pole.
 */

declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\IRequest;
use OCP\IURLGenerator;

final class PageController extends Controller {
    /** Inicializuje ovladač včetně služeb poskytovaných kontejnerem Nextcloudu. */
    public function __construct(IRequest $oRequest, private IURLGenerator $oUrlGenerator, private IAppManager $oAppManager) {
        parent::__construct(Application::APP_ID, $oRequest);
    }

    /** Načte a bezpečně ověří deklarované požadavky na Shared App Core. */
    private function coreManifest(): array {
        $sPath = dirname(__DIR__, 2) . '/appinfo/hc_shared_app_core.json';
        $sRaw = @file_get_contents($sPath);
        if ($sRaw === false) {
            throw new \RuntimeException('Shared App Core dependency manifest is missing.');
        }
        $aManifest = json_decode($sRaw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($aManifest)
            || ($aManifest['contract'] ?? '') !== 'hc-shared-app-core-v1'
            || !is_string($aManifest['requiredVersion'] ?? null)
            || !is_int($aManifest['requiredApiVersion'] ?? null)
            || !is_string($aManifest['downloadUrl'] ?? null)) {
            throw new \RuntimeException('Shared App Core dependency manifest is invalid.');
        }
        return $aManifest;
    }

    /** Vykreslí hlavní stránku aplikace s informacemi o požadovaném Core. */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        $aManifest = $this->coreManifest();
        return new TemplateResponse(Application::APP_ID, 'main', [
            'appVersion' => $this->oAppManager->getAppVersion(Application::APP_ID),
            'requiredCoreVersion' => $aManifest['requiredVersion'],
            'requiredCoreApiVersion' => $aManifest['requiredApiVersion'],
            'coreDownloadUrl' => $aManifest['downloadUrl'],
            'coreStatusUrl' => $this->oUrlGenerator->linkTo('', 'index.php/apps/hc_shared_app_core/api/v1/status'),
            'coreStyleUrl' => $this->oUrlGenerator->linkTo('hc_shared_app_core', 'css/workspace.css'),
            'coreScriptUrl' => $this->oUrlGenerator->linkTo('hc_shared_app_core', 'js/hc_shared_app_core.js'),
            'appScriptUrl' => $this->oUrlGenerator->linkTo(Application::APP_ID, 'js/app.js'),
            'appShellUrl' => $this->oUrlGenerator->linkToRoute('hc_stickynotes.page.shell'),
        ]);
    }

    /** Vykreslí pomocnou prázdnou šablonu aplikace. */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function shell(): TemplateResponse {
        return new TemplateResponse(Application::APP_ID, 'shell', [], 'blank');
    }
}
