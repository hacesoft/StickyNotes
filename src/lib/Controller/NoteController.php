<?php
/* 2026-12-17 / 2.0.40 – Přehled počtů bez obsahu lístečků. Legenda: o objekt, a pole, n číslo, s text, b příznak. */
/* 2026-12-16 / 2.0.39 – Kompatibilní výchozí stav opakování. o objekt, s text, a pole. */
/* 2026-12-16 / 2.0.38 – Opakované úkoly a soukromé šablony. Legenda: o objekt, s text, n číslo, a pole, b příznak. */
/* 2026-12-16 / 2.0.37 – Historie obsahu v transakci s revizí. Legenda: o objekt, s text, n číslo, a pole. */
/* 2026-12-16 / 2.0.36 – Přesuny vlastníka a vratné mazání. Legenda: o objekt, s text, n číslo, a pole, b příznak. */


declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\Note;
use OCA\HcStickyNotes\Service\NoteHistory;
use OCA\HcStickyNotes\Service\Recurrence;
use OCA\HcStickyNotes\Db\NoteMapper;
use OCA\HcStickyNotes\Db\Share;
use OCA\HcStickyNotes\Db\ShareMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IUserManager;
use Psr\Log\LoggerInterface;
use OCA\HcStickyNotes\Service\NotificationService;
use OCA\HcStickyNotes\Service\NoteEditorStorage;

/**
 * API lístečků: 2026-12-16 / 2.0.34 – ochrana proti souběžnému přepsání.
 * Legenda nových proměnných: $o objekt, $a pole, $i celé číslo.
 * Revizi musí posílat klient, aktualizace se provádí atomicky v mapperu.
 */
class NoteController extends Controller {
    // Maximální délka jednoho prostého obsahu v bajtech.
    private const MAX_CONTENT_BYTES = 262144;
    public function __construct(
        IRequest $request,
        private NoteMapper $noteMapper,
        private NoteHistory $oHistory,
        private ShareMapper $shareMapper,
        private IUserSession $userSession,
        private IGroupManager $groupManager,
        private NotificationService $notifications,
        private IUserManager $userManager,
        private LoggerInterface $logger,
        private IDBConnection $db,
        private IConfig $config,
        private NoteEditorStorage $oEditorStorage,
    ) { parent::__construct(Application::APP_ID, $request); }

    private function uid(): string { return $this->userSession->getUser()?->getUID() ?? ''; }
    private function groups(): array { return $this->groupManager->getUserGroupIds($this->userSession->getUser()); }


    private function normalizeAssignment(?string $assignedUid): ?string {
        $assignedUid = trim((string)$assignedUid);
        if ($assignedUid === '') {
            return null;
        }
        if (str_starts_with($assignedUid, 'group:')) {
            $gid = substr($assignedUid, 6);
            return ($gid !== '' && $this->groupManager->groupExists($gid)) ? 'group:' . $gid : null;
        }
        return $this->userManager->userExists($assignedUid) ? $assignedUid : null;
    }

    private function normalizeAssignments(?array $targets, ?string $legacy): array {
        $targets ??= $legacy === null ? [] : [$legacy];
        if (count($targets) > 32) throw new \InvalidArgumentException('Too many assignees');
        $clean = [];
        foreach ($targets as $target) {
            if (!is_string($target)) throw new \InvalidArgumentException('Invalid assignee');
            $value = $this->normalizeAssignment($target);
            if ($value === null && trim($target) !== '') throw new \InvalidArgumentException('Unknown user or group');
            if ($value !== null) $clean[$value] = $value;
        }
        return array_values($clean);
    }

    private function noteAssignments(Note $note): array {
        return array_values(array_unique(array_filter(array_merge(
            [$note->getAssignedUid()],
            $this->shareMapper->assignmentTargets((int)$note->getId()),
        ))));
    }

    private function safeNotifyAssignment(Note $note, ?string $target): void {
        if ($target === null) return;
        try {
            $event = str_starts_with($target, 'group:')
                ? NotificationService::EVENT_ASSIGNED_GROUP
                : NotificationService::EVENT_ASSIGNED_USER;
            foreach ($this->notifications->recipientsForTarget($target) as $recipient) {
                $this->notifications->send($note, $recipient, $event, $this->uid());
            }
        } catch (\Throwable $e) {
            $this->logger->warning('Sticky Notes assignment notification failed', [
                'app' => Application::APP_ID, 'exception' => $e,
                'noteId' => $note->getId(), 'assignedUid' => $target,
            ]);
        }
    }

    /**
     * Vrátí konfliktní HTTP 409 bez odhalování aktuálního obsahu jinému uživateli.
     * @return DataResponse Identifikátor chyby pro lokalizaci na klientovi.
     * Vedlejší účinky: žádné.
     */
    private function conflict(): DataResponse {
        return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], Http::STATUS_CONFLICT);
    }

    /**
     * Ověří, že starý klient neposílá zápis bez ochrany revizí.
     * @param ?int $iRevision Revize od klienta.
     * @return bool Zda jde o kladné číslo.
     * Vedlejší účinky: žádné.
     */
    private function hasRevision(?int $iRevision): bool {
        return $iRevision !== null && $iRevision >= 1;
    }

    #[NoAdminRequired]
    public function list(): DataResponse {
        $notes = $this->noteMapper->findAllForUser($this->uid(), $this->groupManager->getUserGroupIds($this->userSession->getUser()));
        $result = [];
        $userGroups = $this->groups();
        foreach ($notes as $note) {
            $row = $note->jsonSerialize();
            $row['canEdit'] = $this->noteMapper->canEdit($note, $this->uid(), $userGroups);
            $row['assignedUids'] = $this->noteAssignments($note);
            $row['assignedToMe'] = in_array($this->uid(), $row['assignedUids'], true)
                || (bool)array_intersect(array_map(static fn(string $gid): string => 'group:' . $gid, $userGroups), $row['assignedUids']);
            // Seznam příjemců sdílení smí získat pouze vlastník, nikoli jiný čtenář.
            $row['shares'] = $note->getOwnerUid() === $this->uid()
                ? array_values(array_filter($this->shareMapper->findByNote((int)$note->getId()), static fn(Share $share): bool => $share->getPermission() !== 'assign'))
                : [];
            $result[] = $row;
        }
        return new DataResponse($result);
    }

    /**
     * Vytvoří lísteček včetně přiřazení a bezpečně očištěného HTML editoru.
     * @param string $title Titulek, $content prostý obsah, $color barva.
     * @param ?int $categoryId Kategorie, $dueAt termín.
     * @param string $type Druh úkolu, $priority priorita.
     * @param ?string $assignedUid Původní příjemce; $assignedUids více příjemců.
     * @param ?string $period Interval úkolu, prázdný vypíná opakování.
     * @param string $zone Časové pásmo termínu.
     * @param ?array $editor Formátovaný obsah k uložení společně s lístečkem.
     * @return DataResponse Nový lísteček a revize 1, nebo validační chyba.
     * Vedlejší účinky: atomický INSERT, přiřazení, HTML a upozornění po commitu.
     */
    #[NoAdminRequired]
    public function create(string $title = '', string $content = '', string $color = '#4f86f7', ?int $categoryId = null, string $type = 'note', string $priority = 'normal', ?string $assignedUid = null, ?int $dueAt = null, ?array $assignedUids = null, ?array $editor = null, ?string $period = null, string $zone = 'UTC'): DataResponse {
        if (strlen($content) > self::MAX_CONTENT_BYTES) {
            return new DataResponse(['error' => 'Note content is too large'], Http::STATUS_BAD_REQUEST);
        }
        try {
            $aEditorClean = $editor === null ? null : $this->oEditorStorage->prepare($editor);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        $now = time();
        $note = new Note();
        $note->setOwnerUid($this->uid());
        $note->setTitle(mb_substr(trim($title), 0, 255));
        $note->setContent($content);
        $note->setColor(preg_match('/^#[0-9a-fA-F]{6}$/',$color)?strtolower($color):'#4f86f7');
        $note->setCategoryId($categoryId ?: null);
        $note->setType($type === 'task' ? 'task' : 'note');
        $note->setPriority(in_array($priority, ['normal','important'], true) ? $priority : 'normal');
        try {
            $targets = $this->normalizeAssignments($assignedUids, $assignedUid);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        $note->setAssignedUid($targets[0] ?? null);
        $note->setDueAt($dueAt);
        try {
            $note->setRepeatRule(Recurrence::build($period ?? '', $zone, $dueAt, $note->getType()) ?: 'none');
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        $note->setCreatedAt($now);
        $note->setUpdatedAt($now);
        $this->db->beginTransaction();
        try {
            $saved = $this->noteMapper->insert($note);
            $this->shareMapper->replaceExtraAssignments((int)$saved->getId(), array_slice($targets, 1));
            if ($aEditorClean !== null) {
                $this->oEditorStorage->write($saved, $aEditorClean);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($targets as $target) $this->safeNotifyAssignment($saved, $target);
        return new DataResponse($saved, Http::STATUS_CREATED);
    }

    /**
     * Aktualizuje lísteček pouze při shodě revize po ověření ACL.
     * @param int $id ID lístečku; ostatní pole jsou volitelné dílčí změny.
     * @param ?int $revision Revize při otevření editoru, povinná pro zápis.
     * @param ?string $period Interval úkolu, prázdný vypíná opakování.
     * @param string $zone Časové pásmo termínu.
     * @param ?array $editor Sanitizovaný HTML vstup se ukládá při stejném zápisu.
     * @return DataResponse Nová revize nebo HTTP 409 bez zásahu do dat.
     * Vedlejší účinky: SQL CAS UPDATE, případná přiřazení a konfigurace formátování.
     */
    #[NoAdminRequired]
    public function update(int $id, ?string $title = null, ?string $content = null, ?string $color = null, ?int $categoryId = null, ?string $type = null, ?string $priority = null, ?string $assignedUid = null, ?int $dueAt = null, ?array $assignedUids = null, ?int $revision = null, ?array $editor = null, ?string $period = null, string $zone = 'UTC'): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if (!$this->noteMapper->canEdit($note, $this->uid(), $this->groups())) return new DataResponse(['error'=>'Edit permission required'], Http::STATUS_FORBIDDEN);
        if (!$this->hasRevision($revision)) return new DataResponse(['error' => 'Note revision required'], Http::STATUS_BAD_REQUEST);
        if ((int)$note->getRevision() !== $revision) return $this->conflict();
        try {
            $aEditorClean = $editor === null ? null : $this->oEditorStorage->prepare($editor);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], Http::STATUS_BAD_REQUEST);
        }
        $oBefore = clone $note;
        if ($title !== null) $note->setTitle(mb_substr(trim($title), 0, 255));
        if ($content !== null) {
            if (strlen($content) > self::MAX_CONTENT_BYTES) {
                return new DataResponse(['error' => 'Note content is too large'], Http::STATUS_BAD_REQUEST);
            }
            $note->setContent($content);
        }
        if ($color !== null && preg_match('/^#[0-9a-fA-F]{6}$/',$color)) $note->setColor(strtolower($color));
        if ($categoryId !== null) $note->setCategoryId($categoryId ?: null);
        if ($type !== null) $note->setType($type === 'task' ? 'task' : 'note');
        if ($priority !== null && in_array($priority, ['normal','important'], true)) $note->setPriority($priority);
        $newAssignments = [];
        if ($note->getOwnerUid() === $this->uid()
            && ($assignedUids !== null || $assignedUid !== null)) {
            $oldAssignments = $this->noteAssignments($note);
            try {
                $targets = $this->normalizeAssignments($assignedUids, $assignedUid);
            } catch (\InvalidArgumentException $e) {
                return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
            }
            $note->setAssignedUid($targets[0] ?? null);
            $newAssignments = array_diff($targets, $oldAssignments);
        }
        // Nezměněná pole při částečné aktualizaci zůstanou zachována.
        // Explicitní dueAt=null znamená zrušení termínu.
        if ($note->getOwnerUid() === $this->uid()
            && array_key_exists('dueAt', $this->request->getParams())) {
            $note->setDueAt($dueAt);
        }
        if ($note->getOwnerUid() === $this->uid()) {
            $aOld = explode('|', $oBefore->recurrenceRule());
            $sPeriod = $note->getType() === 'task' ? ($period ?? $aOld[0]) : '';
            if ($sPeriod !== $aOld[0] || $note->getDueAt() !== $oBefore->getDueAt()) {
                try {
                    $note->setRepeatRule(Recurrence::build($sPeriod, $period === null ? ($aOld[1] ?? $zone) : $zone,
                        $note->getDueAt(), $note->getType()) ?: 'none');
                } catch (\InvalidArgumentException $oError) {
                    return new DataResponse(['error' => $oError->getMessage()], Http::STATUS_BAD_REQUEST);
                }
            }
        } elseif ($oBefore->recurrenceRule() !== '') {
            $note->setType($oBefore->getType());
        }
        $note->setUpdatedAt(time());
        $this->db->beginTransaction();
        try {
            if (!$this->noteMapper->updateIfRevision($note, $revision)) {
                $this->db->rollBack();
                return $this->conflict();
            }
            $this->oHistory->capture($oBefore, $note, $aEditorClean, $this->uid());
            if (isset($targets)) $this->shareMapper->replaceExtraAssignments($id, array_slice($targets, 1));
            $saved = $this->noteMapper->findForUser($id, $this->uid(), $this->groups());
            if ($aEditorClean !== null) {
                $this->oEditorStorage->write($saved, $aEditorClean);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($newAssignments as $target) $this->safeNotifyAssignment($saved, $target);
        return new DataResponse($saved);
    }

    /**
     * @param string $folder Archiv, šablony nebo koš.
     * @return DataResponse Vlastní lístečky ke čtení bez změny DB.
     */
    #[NoAdminRequired]
    public function stored(string $folder): DataResponse {
        $aRows = [];
        foreach ($this->noteMapper->storedForOwner($this->uid(), $folder) as $oNote) {
            $aRow = $oNote->jsonSerialize();
            if ($folder === 'templates') {
                $aRow['editor'] = $this->oEditorStorage->readForOwner($this->uid(), (int)$oNote->getId());
            }
            $aRows[] = $aRow;
        }
        return new DataResponse($aRows);
    }

    /**
     * @param int $id ID lístečku.
     * @param string $operation Požadovaný přesun.
     * @param ?int $revision Původní revize.
     * @return DataResponse Výsledek podmíněného zápisu nebo konflikt.
     */
    #[NoAdminRequired]
    public function move(int $id, string $operation, ?int $revision = null): DataResponse {
        if (!$this->hasRevision($revision)) {
            return new DataResponse(['error' => 'Note revision required'], Http::STATUS_BAD_REQUEST);
        }
        if (!$this->noteMapper->moveIfRevision($id, $this->uid(), $revision, $operation)) {
            return $this->conflict();
        }
        return new DataResponse(['ok' => true]);
    }

    /**
     * @param int $id ID běžného lístečku.
     * @param ?int $revision Původní revize.
     * @return DataResponse Výsledek přesunu do koše přes původní DELETE.
     */
    #[NoAdminRequired]
    public function delete(int $id, ?int $revision = null): DataResponse {
        return $this->move($id, 'trash', $revision);
    }

    /**
     * Atomicky přepne stav dokončení při shodě revize.
     * @param int $id ID úkolu.
     * @param ?int $revision Revize, na kterou uživatel klikl.
     * @return DataResponse Nová revize a stav, nebo HTTP 409.
     * Vedlejší účinky: SQL CAS UPDATE a upozornění vlastníkovi po commitu.
     */
    #[NoAdminRequired]
    public function complete(int $id, ?int $revision = null): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if (!$this->noteMapper->canEdit($note, $this->uid(), $this->groups())) return new DataResponse(['error'=>'Edit permission required'], Http::STATUS_FORBIDDEN);
        if (!$this->hasRevision($revision)) return new DataResponse(['error' => 'Note revision required'], Http::STATUS_BAD_REQUEST);
        if ((int)$note->getRevision() !== $revision) return $this->conflict();
        $wasCompleted = $note->getCompletedAt() !== null;
        if (!$wasCompleted && $note->recurrenceRule() !== '' && $note->getType() === 'task' && $note->getDueAt()) {
            $note->setDueAt(Recurrence::next($note->recurrenceRule(), $note->getDueAt(), time()));
        } else {
            $note->setCompletedAt($wasCompleted ? null : time());
        }
        $note->setUpdatedAt(time());
        $this->db->beginTransaction();
        try {
            if (!$this->noteMapper->updateIfRevision($note, $revision)) {
                $this->db->rollBack();
                return $this->conflict();
            }
            $saved = $this->noteMapper->findForUser($id, $this->uid(), $this->groups());
            $this->db->commit();
        } catch (\Throwable $oError) {
            $this->db->rollBack();
            throw $oError;
        }
        if ($note->getOwnerUid() !== $this->uid()) {
            $this->notifications->send(
                $saved,
                $note->getOwnerUid(),
                $wasCompleted ? NotificationService::EVENT_TASK_REOPENED : NotificationService::EVENT_TASK_COMPLETED,
                $this->uid()
            );
        }
        return new DataResponse($saved);
    }

    #[NoAdminRequired]
    public function share(int $id, string $shareType, string $shareWith, string $permission = 'view'): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if ($note->getOwnerUid() !== $this->uid()) return new DataResponse(['error'=>'Only owner can share'], Http::STATUS_FORBIDDEN);
        if (!in_array($shareType, ['user','group'], true)) return new DataResponse(['error'=>'Invalid share type'], Http::STATUS_BAD_REQUEST);
        if (!in_array($permission, ['view', 'edit'], true)) return new DataResponse(['error'=>'Invalid share permission'], Http::STATUS_BAD_REQUEST);
        $shareWith = trim($shareWith);
        if ($shareWith === '' || strlen($shareWith) > 255
            || ($shareType === 'user' && !$this->userManager->userExists($shareWith))
            || ($shareType === 'group' && !$this->groupManager->groupExists($shareWith))) {
            return new DataResponse(['error' => 'Unknown user or group'], Http::STATUS_BAD_REQUEST);
        }
        $share = new Share();
        $share->setNoteId($id); $share->setShareType($shareType); $share->setShareWith($shareWith);
        $share->setPermission($permission === 'edit' ? 'edit' : 'view'); $share->setCreatedAt(time());
        $saved = $this->shareMapper->insert($share);
        if ($shareType === 'user' && $shareWith !== $this->uid()) $this->notifications->send($note, $shareWith, NotificationService::EVENT_SHARED, $this->uid());
        return new DataResponse($saved, Http::STATUS_CREATED);
    }

    #[NoAdminRequired]
    public function unshare(int $id, int $shareId): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); $share = $this->shareMapper->findOne($shareId, $id); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if ($note->getOwnerUid() !== $this->uid()) return new DataResponse(['error'=>'Only owner can unshare'], Http::STATUS_FORBIDDEN);
        $this->shareMapper->delete($share); return new DataResponse(['ok'=>true]);
    }


    /**
     * @param int $nId ID běžného lístečku.
     * @return ?Note Pouze vlastní lísteček, bez zápisu.
     */
    private function ownedNote(int $nId): ?Note {
        try {
            $oNote = $this->noteMapper->findForUser($nId, $this->uid(), $this->groups());
            return $oNote->getOwnerUid() === $this->uid() ? $oNote : null;
        } catch (DoesNotExistException) {
            return null;
        }
    }

    /**
     * @param int $id ID lístečku.
     * @param int $version Nula pro seznam, jinak revize pro náhled.
     * @return DataResponse Seznam nebo prostý text pouze vlastníkovi, bez zápisu.
     */
    #[NoAdminRequired]
    public function history(int $id, int $version = 0): DataResponse {
        if (!$this->ownedNote($id)) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }
        if ($version === 0) {
            return new DataResponse($this->oHistory->entries($id));
        }
        $aData = $this->oHistory->snapshot($id, $version);
        if (!$aData) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }
        return new DataResponse(['title' => $aData['title'], 'content' => $aData['content']]);
    }

    /**
     * @param int $id ID lístečku.
     * @param int $version Vybraná historická revize.
     * @param int $revision Aktuální revize očekávaná klientem.
     * @return DataResponse Výsledek transakční obnovy obsahu s uchováním předchozího stavu.
     */
    #[NoAdminRequired]
    public function restoreVersion(int $id, int $version, int $revision): DataResponse {
        $oNote = $this->ownedNote($id);
        if (!$oNote || !($aData = $this->oHistory->snapshot($id, $version))) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }
        if ($revision !== (int)$oNote->getRevision()) {
            return $this->conflict();
        }
        $oBefore = clone $oNote;
        $oNote->setTitle($aData['title']);
        $oNote->setContent($aData['content']);
        $oNote->setUpdatedAt(time());
        $aEditor = $this->oEditorStorage->prepare($aData['editor']);
        $this->db->beginTransaction();
        try {
            if (!$this->noteMapper->updateIfRevision($oNote, $revision)) {
                $this->db->rollBack();
                return $this->conflict();
            }
            $this->oHistory->capture($oBefore, $oNote, $aEditor, $this->uid());
            $this->oEditorStorage->write($oNote, $aEditor);
            $this->db->commit();
        } catch (\Throwable $oError) {
            $this->db->rollBack();
            throw $oError;
        }
        return new DataResponse(['ok' => true]);
    }

    // ------------------------------------------------------------------------
    /** @return DataResponse Čte počty soukromých složek přihlášeného uživatele bez zápisu. */
    #[NoAdminRequired]
    public function counts(): DataResponse {
        return new DataResponse($this->noteMapper->folderCounts($this->uid()));
    }
}
