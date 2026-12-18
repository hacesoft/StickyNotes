<?php
/* 2026-12-16 / 2.0.39 – Kompatibilní výchozí stav opakování. o objekt, s text, a pole. */
/**
 * Soukromé šablony, hromadné přesuny a přenos lístečků ve formátu JSON.
 * Legenda: o objekt, a pole, n číslo, s text, b příznak.
 * 2026-12-16 / 2.0.38 – výběr vlastníka s kontrolou revizí, izolovaný import.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\CategoryMapper;
use OCA\HcStickyNotes\Db\Note;
use OCA\HcStickyNotes\Db\NoteMapper;
use OCA\HcStickyNotes\Service\NoteEditorStorage;
use OCA\HcStickyNotes\Service\Recurrence;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IDBConnection;
use OCP\IRequest;
use OCP\IUserSession;

final class TransferController extends Controller {
    private const FORMAT = 'hc_stickynotes/1';
    private const MAX_BYTES = 5242880;

    /**
     * @param IRequest $request Požadavek Nextcloudu.
     * @param IUserSession $oSession Identita přihlášeného uživatele.
     * @param IDBConnection $oDb Transakční připojení.
     * @param NoteMapper $oNotes Lístečky.
     * @param CategoryMapper $oCategories Viditelné kategorie.
     * @param NoteEditorStorage $oStorage Čtení a sanitace formátování. Bez zápisu.
     */
    public function __construct(
        IRequest $request,
        private IUserSession $oSession,
        private IDBConnection $oDb,
        private NoteMapper $oNotes,
        private CategoryMapper $oCategories,
        private NoteEditorStorage $oStorage,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * @param string $operation Druh operace.
     * @param array $items Seznam dvojic ID a revize.
     * @return DataResponse Export bez identit nebo výsledek jediného transakčního přesunu.
     */
    #[NoAdminRequired]
    public function batch(string $operation, array $items): DataResponse {
        $sUid = $this->oSession->getUser()?->getUID() ?? '';
        if ($sUid === '' || !array_is_list($items) || !$items || count($items) > 100
            || !in_array($operation, ['export', 'archive', 'trash', 'restore', 'unarchive'], true)) {
            return new DataResponse(['error' => 'Invalid selection'], 400);
        }
        $aExpected = [];
        foreach ($items as $aItem) {
            if (!is_int($aItem['id'] ?? null) || !is_int($aItem['revision'] ?? null)
                || $aItem['id'] < 1 || $aItem['revision'] < 1 || isset($aExpected[$aItem['id']])) {
                return new DataResponse(['error' => 'Invalid selection'], 400);
            }
            $aExpected[$aItem['id']] = $aItem['revision'];
        }
        $aMoves = [
            'archive' => [0 => 'archive'],
            'unarchive' => [1 => 'unarchive'],
            'trash' => [0 => 'trash', 1 => 'trashArchived', 4 => 'trashTemplate'],
            'restore' => [2 => 'restore', 3 => 'restoreArchived', 5 => 'restoreTemplate'],
        ];
        $aExport = [];
        $nSize = 100;
        $aNames = [];
        if ($operation === 'export') {
            foreach ($this->oCategories->findVisible($sUid) as $oCategory) {
                $aNames[$oCategory->getId()] = $oCategory->getName();
            }
        }
        $this->oDb->beginTransaction();
        try {
            $aNotes = $this->oNotes->selectedForOwner($sUid, array_keys($aExpected));
            if (count($aNotes) !== count($aExpected)) {
                throw new \UnexpectedValueException();
            }
            foreach ($aNotes as $oNote) {
                $nId = (int)$oNote->getId();
                $nState = (int)$oNote->getStorageState();
                if ($oNote->getOwnerUid() !== $sUid || (int)$oNote->getRevision() !== ($aExpected[$nId] ?? 0)) {
                    throw new \UnexpectedValueException();
                }
                if ($operation === 'export' && in_array($nState, [0, 1, 4], true)) {
                    $aRow = array_intersect_key($oNote->jsonSerialize(), array_flip([
                        'title', 'content', 'color', 'type', 'priority', 'completedAt', 'dueAt', 'storageState', 'repeatRule',
                    ]));
                    $aRow['category'] = $aNames[(int)$oNote->getCategoryId()] ?? null;
                    $aRow['editor'] = $this->oStorage->readForOwner($sUid, $nId);
                    $nSize += strlen(json_encode($aRow, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) + 1;
                    if ($nSize > self::MAX_BYTES) {
                        $this->oDb->rollBack();
                        return new DataResponse(['error' => 'File too large'], 413);
                    }
                    $aExport[] = $aRow;
                } elseif (!isset($aMoves[$operation][$nState])
                    || !$this->oNotes->moveIfRevision($nId, $sUid, $aExpected[$nId], $aMoves[$operation][$nState])) {
                    throw new \UnexpectedValueException();
                }
            }
            $this->oDb->commit();
        } catch (\Throwable $oError) {
            $this->oDb->rollBack();
            if ($oError instanceof \UnexpectedValueException) {
                return new DataResponse(['error' => 'Note changed by another user', 'code' => 'NOTE_CONFLICT'], 409);
            }
            throw $oError;
        }
        return new DataResponse($operation === 'export'
            ? ['format' => self::FORMAT, 'notes' => $aExport] : ['count' => count($items)]);
    }

    /**
     * @param array $aRow Obsah jedné položky z JSON.
     * @param string $sUid Vlastník určený relací.
     * @param array $aCategories Mapa jednoznačných názvů kategorií.
     * @return array Nová soukromá entita a vyčištěná pole editoru, bez zápisu.
     */
    private function prepareRow(array $aRow, string $sUid, array $aCategories): array {
        $nState = $aRow['storageState'] ?? 0;
        $nDue = $aRow['dueAt'] ?? null;
        $nDone = $aRow['completedAt'] ?? null;
        $sRule = $aRow['repeatRule'] ?? '';
        if (!is_string($aRow['title'] ?? null) || mb_strlen($aRow['title']) > 255
            || !is_string($aRow['content'] ?? null) || strlen($aRow['content']) > 262144
            || !is_string($aRow['color'] ?? null) || !preg_match('/^#[a-f0-9]{6}$/iD', $aRow['color'])
            || !in_array($aRow['type'] ?? null, ['task', 'note'], true)
            || !in_array($aRow['priority'] ?? null, ['normal', 'important'], true)
            || !in_array($nState, [0, 1, 4], true) || !is_string($sRule)
            || !is_string($aRow['category'] ?? '') || !is_array($aRow['editor'] ?? null)) {
            throw new \InvalidArgumentException();
        }
        foreach ([$nDue, $nDone] as $nDate) {
            if ($nDate !== null && (!is_int($nDate) || $nDate < 1 || $nDate > 253402300799)) {
                throw new \InvalidArgumentException();
            }
        }
        if ($nState === 4) {
            $nDue = $nDone = null;
            $sRule = '';
        } elseif ($sRule !== '') {
            $aRule = explode('|', $sRule);
            if (count($aRule) !== 3 || $aRule[0] === ''
                || !preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])-([01][0-9]|2[0-3])-[0-5][0-9]$/D', $aRule[2])) {
                throw new \InvalidArgumentException();
            }
            Recurrence::build($aRule[0], $aRule[1], $nDue, $aRow['type']);
        }
        $oNote = new Note();
        $oNote->setOwnerUid($sUid);
        $oNote->setTitle($aRow['title']);
        $oNote->setContent($aRow['content']);
        $oNote->setColor($aRow['color']);
        $oNote->setCategoryId($aCategories[$aRow['category'] ?? ''] ?? null);
        $oNote->setType($aRow['type']);
        $oNote->setPriority($aRow['priority']);
        $oNote->setStorageState($nState);
        $oNote->setDueAt($nDue);
        $oNote->setRepeatRule($sRule ?: 'none');
        $oNote->setCompletedAt($nDone);
        $oNote->setCreatedAt(time());
        $oNote->setUpdatedAt(time());
        return [$oNote, $this->oStorage->prepare($aRow['editor'])];
    }

    /**
     * @param string $format Verze formátu.
     * @param array $notes Nejvýše 100 nových lístečků nebo šablon.
     * @return DataResponse Počet vložených položek. Při chybě se dávka neuloží.
     */
    #[NoAdminRequired]
    public function ingest(string $format, array $notes): DataResponse {
        $sUid = $this->oSession->getUser()?->getUID() ?? '';
        if ($sUid === '' || $format !== self::FORMAT || !array_is_list($notes) || !$notes || count($notes) > 100
            || strlen(json_encode($notes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) > self::MAX_BYTES) {
            return new DataResponse(['error' => 'Invalid notes file'], 400);
        }
        $aCategories = [];
        foreach ($this->oCategories->findVisible($sUid) as $oCategory) {
            $sName = $oCategory->getName();
            $aCategories[$sName] = array_key_exists($sName, $aCategories) ? null : $oCategory->getId();
        }
        $aPrepared = [];
        try {
            foreach ($notes as $aRow) {
                if (!is_array($aRow)) {
                    throw new \InvalidArgumentException();
                }
                $aPrepared[] = $this->prepareRow($aRow, $sUid, $aCategories);
            }
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => 'Invalid notes file'], 400);
        }
        $this->oDb->beginTransaction();
        try {
            foreach ($aPrepared as [$oNote, $aEditor]) {
                $oSaved = $this->oNotes->insert($oNote);
                $this->oStorage->write($oSaved, $aEditor);
            }
            $this->oDb->commit();
        } catch (\Throwable $oError) {
            $this->oDb->rollBack();
            throw $oError;
        }
        return new DataResponse(['count' => count($notes)], 201);
    }
}
