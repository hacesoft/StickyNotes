<?php
/* 2026-12-17 / 2.0.40 – Volitelná osobní počítadla. Legenda: o objekt, a pole, n číslo, s text, b příznak. */
/**
 * 2026-12-16 / 2.0.37 – Správcovská volba doby uchování koše.
 * Change history: 2026-11-30 — per-user pagination and note display; Dashboard widget dimensions are administrator-only app configuration.
 * 2026-12-01 / 2.0.22 — separate per-user desktop sidebar state; administrator Dashboard settings unchanged.
 * 2026-12-02 / 2.0.27: Admin-only per-app settings visibility, including independent Core 0.20.9 About policy.
 * 2026-12-02 / 2.0.27: Server-enforced app-specific About controls (no legacy global Core policy).
 * Hungarian notation: b=boolean, n=number, s=string, a=array, o=object.
 * Public API parameter names are retained for request-binding compatibility.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Service\NotificationService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http;
use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;

class SettingsController extends Controller {
    public function __construct(
        IRequest $request,
        private IConfig $config,
        private IUserSession $session,
        private IGroupManager $oGroupManager,
        private NotificationService $notifications,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    private function uid(): string { return $this->session->getUser()?->getUID() ?? ''; }

    /** Evaluate global dashboard-edit authorization using the Nextcloud administrator role. */
    private function isWidgetAdmin(): bool {
        $sUid = $this->uid();
        return $sUid !== '' && $this->oGroupManager->isAdmin($sUid);
    }

    /**
     * @brief Vrati jednotne globalni predvolby viditelnosti zalozek aplikace.
     * @return array<string,bool> Verejna konfigurace viditelnosti, ne uzivatelska data.
     */
    private function globalSettingsVisibility(): array {
        $aDefaults = [
            'widget' => false, // Widget API is administrator-only even when the tab is visible.
            'layout' => true,
            'notifications' => true,
            'notifyNextcloud' => true,
            'notifyNtfy' => true,
        ];
        $sStored = $this->config->getAppValue(Application::APP_ID, 'settings_visibility_v1', '{}');
        $aStored = json_decode($sStored, true);
        if (!is_array($aStored)) {
            return $aDefaults;
        }
        foreach ($aDefaults as $sKey => $bDefault) {
            if (isset($aStored[$sKey]) && is_bool($aStored[$sKey])) {
                $aDefaults[$sKey] = $aStored[$sKey];
            }
        }
        return $aDefaults;
    }

    /**
     * @brief Administrators choose visibility only; permissions to change data stay independent.
     * @param array $visibility Exactly five boolean settings.
     * @param string|null $aboutVisibility Optional own-app Core About policy: all/admin.
     * @return DataResponse Effective global settings visibility and own About policy.
     */
    #[NoAdminRequired]
    public function saveVisibility(array $visibility = [], ?string $aboutVisibility = null): DataResponse {
        if (!$this->isWidgetAdmin()) {
            return new DataResponse(['error' => 'Administrator required'], Http::STATUS_FORBIDDEN);
        }
        // Native Nextcloud AppFramework CSRF protection applies to this PUT endpoint.
        // Never accept the application ID from the client.
        if ($aboutVisibility !== null && !in_array($aboutVisibility, ['all', 'admin'], true)) {
            return new DataResponse(['error' => 'Invalid About visibility'], Http::STATUS_BAD_REQUEST);
        }
        $aDefaults = $this->globalSettingsVisibility();
        if (count($visibility) !== count($aDefaults) || array_diff(array_keys($visibility), array_keys($aDefaults))) {
            return new DataResponse(['error' => 'Invalid settings visibility keys'], Http::STATUS_BAD_REQUEST);
        }
        foreach ($aDefaults as $sKey => $bDefault) {
            if (!array_key_exists($sKey, $visibility) || !is_bool($visibility[$sKey])) {
                return new DataResponse(['error' => 'Invalid settings visibility value'], Http::STATUS_BAD_REQUEST);
            }
        }
        $aVisibility = array_intersect_key($visibility, $aDefaults);
        $this->config->setAppValue(Application::APP_ID, 'settings_visibility_v1', json_encode($aVisibility, JSON_THROW_ON_ERROR));
        // Core >= 0.20.9 reads this exact per-application key.
        // Do not write to hc_shared_app_core or modify its technical-information policy.
        if ($aboutVisibility !== null) {
            $this->config->setAppValue(Application::APP_ID, 'core_about_visibility', $aboutVisibility);
        }
        return new DataResponse([
            'securityVisibility' => $this->globalSettingsVisibility(),
            'aboutVisibility' => $this->config->getAppValue(Application::APP_ID, 'core_about_visibility', 'all'),
        ]);
    }

    /** Global layout never reads or overwrites the former user-specific widget dimensions. */
    private function globalWidgetLayout(): array {
        $nColumns = (int)$this->config->getAppValue(Application::APP_ID, 'widget_columns', '2');
        $nRows = (int)$this->config->getAppValue(Application::APP_ID, 'widget_rows', '4');
        return [
            'widgetColumns' => max(1, min(4, $nColumns)),
            'widgetRows' => max(1, min(6, $nRows)),
        ];
    }

    private function jsonArray(string $key): array {
        $raw = $this->config->getUserValue($this->uid(), Application::APP_ID, $key, '[]');
        $value = json_decode($raw, true);
        return is_array($value) ? array_values($value) : [];
    }

    /** Read personal preferences together with the common read-only Dashboard layout. */
    #[NoAdminRequired]
    public function get(): DataResponse {
        $uid = $this->uid();
        $aWidget = $this->globalWidgetLayout();
        return new DataResponse([
            'baseColor' => $this->config->getUserValue($uid, Application::APP_ID, 'base_color', '#fff59d'),
            'markerMode' => $this->config->getUserValue($uid, Application::APP_ID, 'marker_mode', 'header'),
            'markerSize' => (int)$this->config->getUserValue($uid, Application::APP_ID, 'marker_size', '7'),
            'pinnedNoteIds' => array_map('intval', $this->jsonArray('pinned_note_ids')),
            'noteOrder' => array_map('intval', $this->jsonArray('note_order')),
            'sortMode' => $this->config->getUserValue($uid, Application::APP_ID, 'sort_mode', 'manual'),
            'widgetColumns' => $aWidget['widgetColumns'],
            'widgetRows' => $aWidget['widgetRows'],
            'canManageWidget' => $this->isWidgetAdmin(),
            'trashDays' => $this->trashDays(),
            'canManageSecurity' => $this->isWidgetAdmin(),
            'aboutVisibility' => $this->isWidgetAdmin()
                ? $this->config->getAppValue(Application::APP_ID, 'core_about_visibility', 'all')
                : null,
            'securityVisibility' => $this->globalSettingsVisibility(),
            'pageSize' => (int)$this->config->getUserValue($uid, Application::APP_ID, 'page_size', '24'),
            'showAssignees' => $this->config->getUserValue($uid, Application::APP_ID, 'show_assignees', '1') === '1',
            'showCategories' => $this->config->getUserValue($uid, Application::APP_ID, 'show_categories', '1') === '1',
            'showCounts' => $this->config->getUserValue($uid, Application::APP_ID, 'show_counts', '0') === '1',
            'showDueDates' => $this->config->getUserValue($uid, Application::APP_ID, 'show_due_dates', '1') === '1',
            'layoutWidth' => $this->config->getUserValue($uid, Application::APP_ID, 'layout_width', 'full'),
            // Vlastni volba: trvale zobrazeny panel na desktopu nebo skryty za ouskem.
            'sidebarExpanded' => $this->config->getUserValue($uid, Application::APP_ID, 'sidebar_expanded', '1') === '1',
            'helpMode' => $this->config->getUserValue($uid, Application::APP_ID, 'help_mode', '0') === '1',
            'randomTilt' => $this->config->getUserValue($uid, Application::APP_ID, 'random_tilt', '1') === '1',
            'noteShadow' => $this->config->getUserValue($uid, Application::APP_ID, 'note_shadow', '1') === '1',
            'notifications' => $this->notifications->getPreferences($uid, false),
        ]);
    }

    /** Update personal preferences only; never modify notes or another user's data. */
    #[NoAdminRequired]
    public function save(
        string $baseColor = '#fff59d', string $markerMode = 'header', int $markerSize = 7,
        string $sortMode = 'manual',
        int $pageSize = 24, string $layoutWidth = 'full', bool $helpMode = false,
        bool $randomTilt = true, bool $noteShadow = true,
        bool $showAssignees = true, bool $showCategories = true, bool $showDueDates = true,
        bool $nextcloudEnabled = true, bool $ntfyEnabled = false,
        string $ntfyServer = 'https://ntfy.sh', string $ntfyTopic = '', ?string $ntfyToken = null,
        array $notificationEvents = [], ?bool $showCounts = null
    ): DataResponse {
        $modes = ['full','header','left','corner','border','badge'];
        if (!in_array($markerMode, $modes, true)) $markerMode = 'header';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $baseColor)) $baseColor = '#fff59d';
        $markerSize = max(2, min(16, $markerSize));
        if (!in_array($sortMode, ['manual','category','newest','oldest'], true)) $sortMode = 'manual';
        $uid = $this->uid();
        $aVisibility = $this->globalSettingsVisibility();
        $bAdmin = $this->isWidgetAdmin();
        $bMayEditLayout = $bAdmin || $aVisibility['layout'];
        $bMayEditNextcloud = $bAdmin || ($aVisibility['notifications'] && $aVisibility['notifyNextcloud']);
        $bMayEditNtfy = $bAdmin || ($aVisibility['notifications'] && $aVisibility['notifyNtfy']);
        $aCurrentNotifications = $this->notifications->getPreferences($uid, false);
        // Hidden controls never change a personal channel, token, or its delivery state.
        if (!$bMayEditNextcloud) {
            $nextcloudEnabled = (bool)$aCurrentNotifications['nextcloudEnabled'];
        }
        if (!$bMayEditNtfy) {
            $ntfyEnabled = (bool)$aCurrentNotifications['ntfyEnabled'];
            $ntfyServer = (string)$aCurrentNotifications['ntfyServer'];
            $ntfyTopic = (string)$aCurrentNotifications['ntfyTopic'];
            $ntfyToken = null;
        }
        if (!$bMayEditNextcloud && !$bMayEditNtfy) {
            $notificationEvents = $aCurrentNotifications['events'];
        }
        // Neplatné externí cíle nesmějí způsobit částečně uložené nastavení.
        try {
            $this->notifications->validatePreferences($uid, $ntfyEnabled, $ntfyServer, $ntfyTopic, $ntfyToken);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        if ($bMayEditLayout) {
        $this->config->setUserValue($uid, Application::APP_ID, 'base_color', strtolower($baseColor));
        $this->config->setUserValue($uid, Application::APP_ID, 'marker_mode', $markerMode);
        $this->config->setUserValue($uid, Application::APP_ID, 'marker_size', (string)$markerSize);
        $this->config->setUserValue($uid, Application::APP_ID, 'sort_mode', $sortMode);
        if (!in_array($pageSize, [0,12,24,36,48,72], true)) $pageSize = 24;
        $this->config->setUserValue($uid, Application::APP_ID, 'page_size', (string)$pageSize);
        $layoutWidth = in_array($layoutWidth, ['full','centered'], true) ? $layoutWidth : 'full';
        $this->config->setUserValue($uid, Application::APP_ID, 'layout_width', $layoutWidth);
        $this->config->setUserValue($uid, Application::APP_ID, 'help_mode', $helpMode ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'random_tilt', $randomTilt ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'note_shadow', $noteShadow ? '1' : '0');
        // Presentation preferences are strictly per-user: never change note data or grants.
        $bShowAssignees = $showAssignees;
        $bShowCategories = $showCategories;
        if ($showCounts !== null) {
            $this->config->setUserValue($uid, Application::APP_ID, 'show_counts', $showCounts ? '1' : '0');
        }
        $bShowDueDates = $showDueDates;
        $this->config->setUserValue($uid, Application::APP_ID, 'show_assignees', $bShowAssignees ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'show_categories', $bShowCategories ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'show_due_dates', $bShowDueDates ? '1' : '0');
        }
        if ($bMayEditNextcloud || $bMayEditNtfy) {
        try {
            $this->notifications->savePreferences($uid, $nextcloudEnabled, $ntfyEnabled, $ntfyServer, $ntfyTopic, $ntfyToken, $notificationEvents);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        }
        return $this->get();
    }

    /**
     * @brief Ulozi vyhradne osobni preferenci levého panelu, bez zmen notifikaci nebo dat.
     * @param bool $expanded True = rozsireny desktopovy panel.
     * @return DataResponse Potvrzeni aktualniho stavu.
     */
    #[NoAdminRequired]
    public function saveSidebar(bool $expanded = true): DataResponse {
        $sUid = $this->uid();
        if ($sUid === '') {
            return new DataResponse(['error' => 'Login required'], Http::STATUS_FORBIDDEN);
        }
        $bExpanded = $expanded;
        $this->config->setUserValue($sUid, Application::APP_ID, 'sidebar_expanded', $bExpanded ? '1' : '0');
        return new DataResponse(['sidebarExpanded' => $bExpanded]);
    }

    /** Save Dashboard columns and rows for all users; never alter personal settings or note data. */
    #[NoAdminRequired]
    public function saveWidget(int $columns = 2, int $rows = 4): DataResponse {
        if (!$this->isWidgetAdmin()) {
            return new DataResponse(['error' => 'Administrator required'], Http::STATUS_FORBIDDEN);
        }
        if ($columns < 1 || $columns > 4 || $rows < 1 || $rows > 6) {
            return new DataResponse(['error' => 'Invalid Dashboard dimensions'], Http::STATUS_BAD_REQUEST);
        }
        $nColumns = $columns;
        $nRows = $rows;
        $this->config->setAppValue(Application::APP_ID, 'widget_columns', (string)$nColumns);
        $this->config->setAppValue(Application::APP_ID, 'widget_rows', (string)$nRows);
        return new DataResponse($this->globalWidgetLayout());
    }

    #[NoAdminRequired]
    public function testNtfy(): DataResponse {
        $aVisibility = $this->globalSettingsVisibility();
        if (!$this->isWidgetAdmin() && (!$aVisibility['notifications'] || !$aVisibility['notifyNtfy'])) {
            return new DataResponse(['error' => 'Notification settings are restricted'], Http::STATUS_FORBIDDEN);
        }
        try {
            $this->notifications->testNtfy($this->uid());
            return new DataResponse(['ok' => true]);
        } catch (\Throwable $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
    }

    #[NoAdminRequired]
    public function saveLayout(array $pinnedNoteIds = [], array $noteOrder = []): DataResponse {
        if (count($pinnedNoteIds) > 1000 || count($noteOrder) > 1000) {
            return new DataResponse(['error' => 'Too many layout items'], Http::STATUS_BAD_REQUEST);
        }
        foreach (array_merge($pinnedNoteIds, $noteOrder) as $value) {
            if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
                return new DataResponse(['error' => 'Invalid note ID'], Http::STATUS_BAD_REQUEST);
            }
        }
        $pinned = array_values(array_unique(array_filter(array_map('intval', $pinnedNoteIds), static fn(int $id): bool => $id > 0)));
        $order = array_values(array_unique(array_filter(array_map('intval', $noteOrder), static fn(int $id): bool => $id > 0)));
        $this->config->setUserValue($this->uid(), Application::APP_ID, 'pinned_note_ids', json_encode($pinned, JSON_THROW_ON_ERROR));
        $this->config->setUserValue($this->uid(), Application::APP_ID, 'note_order', json_encode($order, JSON_THROW_ON_ERROR));
        return $this->get();
    }

    /** @return int Počet dní pro celý server, neplatná konfigurace znamená vypnuto. Pouze čtení. */
    private function trashDays(): int {
        $aPolicy = json_decode($this->config->getAppValue(Application::APP_ID, 'trash_policy', ''), true);
        $nDays = $aPolicy['days'] ?? 0;
        return in_array($nDays, [30, 60, 90], true) ? $nDays : 0;
    }

    /**
     * @param int $days Počet dní, nula vypne úklid.
     * @param bool $confirmed Výslovný souhlas se zapnutím trvalého mazání.
     * @return DataResponse Stav po zápisu globálního nastavení správce.
     */
    public function retention(int $days, bool $confirmed = false): DataResponse {
        if (!$this->isWidgetAdmin()) {
            return new DataResponse(['error' => 'Administrator required'], Http::STATUS_FORBIDDEN);
        }
        if (!in_array($days, [0, 30, 60, 90], true) || ($days !== 0 && !$confirmed)) {
            return new DataResponse(['error' => 'Forbidden'], Http::STATUS_BAD_REQUEST);
        }
        if ($days !== $this->trashDays()) {
            $this->config->setAppValue(Application::APP_ID, 'trash_policy', json_encode([
                'days' => $days, 'start' => time(),
            ], JSON_THROW_ON_ERROR));
        }
        return new DataResponse(['trashDays' => $days]);
    }
}
