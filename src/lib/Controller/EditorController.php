<?php
/* 2026-12-16 / 2.0.37 – Historie obsahu v transakci s revizí. Legenda: o objekt, s text, n číslo, a pole. */

declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Service\NoteHistory;
use OCA\HcStickyNotes\Db\NoteMapper;
use OCA\HcStickyNotes\Service\NoteEditorStorage;
use OCP\IDBConnection;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Editor HTML: 2.0.34 / 2026-12-16 – oddělené API musí také ověřit revizi.
 * Legenda nových proměnných: $o objekt, $a pole, $i číslo.
 */
class EditorController extends Controller {
    public function __construct(
        IRequest $request,
        private NoteMapper $noteMapper,
        private NoteHistory $oHistory,
        private IUserSession $userSession,
        private IGroupManager $groupManager,
        private NoteEditorStorage $oStorage,
        private IDBConnection $oDb,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    private function uid(): string {
        return $this->userSession->getUser()?->getUID() ?? '';
    }

    #[NoAdminRequired]
    public function list(): DataResponse {
        $user = $this->userSession->getUser();
        $groups = $user ? $this->groupManager->getUserGroupIds($user) : [];
        $notes = $this->noteMapper->findAllForUser($this->uid(), $groups);

        $result = [];
        foreach ($notes as $note) {
            $result[(string)$note->getId()] = $this->oStorage->readForOwner(
                $note->getOwnerUid(),
                (int)$note->getId()
            );
        }

        return new DataResponse($result);
    }

    /**
     * Kompatibilní samostatné uložení HTML: vyžaduje stejnou revizi jako hlavní API.
     * @param int $id ID poznámky.
     * @param array $editor HTML vstup titleHtml a bodyHtml.
     * @param ?int $revision Očekávaná revize před zápisem.
     * @return DataResponse Revize + 1 nebo konflikt HTTP 409.
     * Vedlejší účinky: SQL CAS a zápis formátování vlastníkovi v transakci.
     */
    #[NoAdminRequired]
    public function save(int $id, array $editor = [], ?int $revision = null): DataResponse {
        try {
            $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groupManager->getUserGroupIds($this->userSession->getUser()));
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }

        if (!$this->noteMapper->canEdit($note, $this->uid(), $this->groupManager->getUserGroupIds($this->userSession->getUser()))) {
            return new DataResponse(['error' => 'Edit permission required'], Http::STATUS_FORBIDDEN);
        }

        if ($revision === null || $revision < 1) {
            return new DataResponse(['error' => 'Note revision required'], Http::STATUS_BAD_REQUEST);
        }
        if ((int)$note->getRevision() !== $revision) {
            return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], Http::STATUS_CONFLICT);
        }
        try {
            $aClean = $this->oStorage->prepare($editor);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => $oError->getMessage()], Http::STATUS_BAD_REQUEST);
        }

        // Samostatná klientská cesta vyžaduje atomickou revizi stejně jako hlavní API.
        $this->oDb->beginTransaction();
        try {
            if (!$this->noteMapper->touchIfRevision($note, $revision)) {
                $this->oDb->rollBack();
                return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], Http::STATUS_CONFLICT);
            }
            $this->oHistory->capture($note, $note, $aClean, $this->uid());
            $this->oStorage->write($note, $aClean);
            $this->oDb->commit();
        } catch (\Throwable $oError) {
            $this->oDb->rollBack();
            throw $oError;
        }

        return new DataResponse(['ok' => true, 'editor' => $aClean, 'revision' => $revision + 1]);
    }

    #[NoAdminRequired]
    /**
     * Vymaže samostatné HTML formátování pouze při shodě revize vlastníka.
     * @param int $id ID lístečku.
     * @param ?int $revision Revize otevřená v klientovi.
     * @return DataResponse Potvrzení nebo HTTP 409.
     * Vedlejší účinky: změna revize a smazání jediného záznamu formátování.
     */
    public function delete(int $id, ?int $revision = null): DataResponse {
        try {
            $note = $this->noteMapper->findForUser($id, $this->uid(), $this->groupManager->getUserGroupIds($this->userSession->getUser()));
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'Not found'], Http::STATUS_NOT_FOUND);
        }

        if ($note->getOwnerUid() !== $this->uid()) {
            return new DataResponse(['error' => 'Owner permission required'], Http::STATUS_FORBIDDEN);
        }
        if ($revision === null || $revision < 1) {
            return new DataResponse(['error' => 'Note revision required'], Http::STATUS_BAD_REQUEST);
        }
        if ((int)$note->getRevision() !== $revision) {
            return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], Http::STATUS_CONFLICT);
        }

        $this->oDb->beginTransaction();
        try {
            if (!$this->noteMapper->touchIfRevision($note, $revision)) {
                $this->oDb->rollBack();
                return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], Http::STATUS_CONFLICT);
            }
            $this->oHistory->capture($note, $note, ['titleHtml' => '', 'bodyHtml' => ''], $this->uid());
            $this->oStorage->delete($note->getOwnerUid(), $id);
            $this->oDb->commit();
        } catch (\Throwable $oError) {
            $this->oDb->rollBack();
            throw $oError;
        }

        return new DataResponse(['ok' => true, 'revision' => $revision + 1]);
    }
}
