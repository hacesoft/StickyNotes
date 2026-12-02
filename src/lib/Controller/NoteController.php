<?php

declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\Note;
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

class NoteController extends Controller {
    // Maximální délka jednoho prostého obsahu v bajtech.
    private const MAX_CONTENT_BYTES = 262144;
    public function __construct(
        IRequest $request,
        private NoteMapper $noteMapper,
        private ShareMapper $shareMapper,
        private IUserSession $userSession,
        private IGroupManager $groupManager,
        private NotificationService $notifications,
        private IUserManager $userManager,
        private LoggerInterface $logger,
        private IDBConnection $db,
        private IConfig $config,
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

    #[NoAdminRequired]
    public function create(string $title = '', string $content = '', string $color = '#4f86f7', ?int $categoryId = null, string $type = 'note', string $priority = 'normal', ?string $assignedUid = null, ?int $dueAt = null, ?array $assignedUids = null): DataResponse {
        if (strlen($content) > self::MAX_CONTENT_BYTES) {
            return new DataResponse(['error' => 'Note content is too large'], Http::STATUS_BAD_REQUEST);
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
        $note->setCreatedAt($now);
        $note->setUpdatedAt($now);
        $this->db->beginTransaction();
        try {
            $saved = $this->noteMapper->insert($note);
            $this->shareMapper->replaceExtraAssignments((int)$saved->getId(), array_slice($targets, 1));
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($targets as $target) $this->safeNotifyAssignment($saved, $target);
        return new DataResponse($saved, Http::STATUS_CREATED);
    }

    #[NoAdminRequired]
    public function update(int $id, ?string $title = null, ?string $content = null, ?string $color = null, ?int $categoryId = null, ?string $type = null, ?string $priority = null, ?string $assignedUid = null, ?int $dueAt = null, ?array $assignedUids = null): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if (!$this->noteMapper->canEdit($note, $this->uid(), $this->groups())) return new DataResponse(['error'=>'Edit permission required'], Http::STATUS_FORBIDDEN);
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
        $note->setUpdatedAt(time());
        $this->db->beginTransaction();
        try {
            $saved = $this->noteMapper->update($note);
            if (isset($targets)) $this->shareMapper->replaceExtraAssignments($id, array_slice($targets, 1));
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($newAssignments as $target) $this->safeNotifyAssignment($saved, $target);
        return new DataResponse($saved);
    }

    #[NoAdminRequired]
    public function delete(int $id): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if ($note->getOwnerUid() !== $this->uid()) return new DataResponse(['error'=>'Only owner can delete'], Http::STATUS_FORBIDDEN);
        $this->db->beginTransaction();
        try {
            foreach ($this->shareMapper->findByNote($id) as $share) $this->shareMapper->delete($share);
            $this->noteMapper->delete($note);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        // Formátování je uloženo v konfiguraci vlastníka, mimo tabulku poznámek.
        // Při smazání ho uklidíme, aby nezůstal citlivý osiřelý obsah.
        try {
            $this->config->deleteUserValue($this->uid(), Application::APP_ID, 'note_editor_' . $id);
        } catch (\Throwable $e) {
            $this->logger->warning('Sticky Notes editor cleanup failed', ['exception' => $e, 'noteId' => $id]);
        }
        return new DataResponse(['ok'=>true]);
    }

    #[NoAdminRequired]
    public function complete(int $id): DataResponse {
        try { $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groups()); } catch (DoesNotExistException) { return new DataResponse(['error'=>'Not found'], Http::STATUS_NOT_FOUND); }
        if (!$this->noteMapper->canEdit($note, $this->uid(), $this->groups())) return new DataResponse(['error'=>'Edit permission required'], Http::STATUS_FORBIDDEN);
        $wasCompleted = $note->getCompletedAt() !== null;
        $note->setCompletedAt($wasCompleted ? null : time());
        $note->setUpdatedAt(time());
        $saved = $this->noteMapper->update($note);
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

}
