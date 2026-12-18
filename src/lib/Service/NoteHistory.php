<?php
/**
 * Historie obsahu lístečků. Legenda: o objekt, a pole, n číslo, s text.
 * 2026-12-16 / 2.0.37 – nejvýše dvacet předchozích verzí na lísteček.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Service;

use OCA\HcStickyNotes\Db\Note;
use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;

final class NoteHistory {
    private const TABLE = 'hc_stickynotes_history';
    private const LIMIT = 20;

    /**
     * @param IDBConnection $oDb Připojení sdílené s transakcí lístečku.
     * @param NoteEditorStorage $oStorage Úložiště HTML vlastníka. Bez zápisu.
     */
    public function __construct(private IDBConnection $oDb, private NoteEditorStorage $oStorage) {
    }

    /**
     * Uloží původní obsah po úspěšném zamčení revize, před přepsáním HTML.
     * @param Note $oBefore Původní lísteček.
     * @param Note $oAfter Nová data.
     * @param ?array $aNextEditor Nové HTML nebo null při ponechání formátování.
     * @param string $sActor Uživatel provádějící změnu.
     * @return void V rámci otevřené transakce vloží snímek a odstraní nejstarší přebytek.
     */
    public function capture(Note $oBefore, Note $oAfter, ?array $aNextEditor, string $sActor): void {
        $nId = (int)$oBefore->getId();
        $aEditor = $this->oStorage->readForOwner($oBefore->getOwnerUid(), $nId);
        if ($oBefore->getTitle() === $oAfter->getTitle()
            && $oBefore->getContent() === $oAfter->getContent()
            && ($aNextEditor === null || $aEditor === $aNextEditor)) {
            return;
        }
        $sPayload = json_encode([
            'title' => $oBefore->getTitle(),
            'content' => $oBefore->getContent(),
            'editor' => $aEditor,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $oQuery = $this->oDb->getQueryBuilder();
        $oQuery->insert(self::TABLE)->values([
            'note_id' => $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT),
            'revision' => $oQuery->createNamedParameter((int)$oBefore->getRevision(), IQueryBuilder::PARAM_INT),
            'changed_at' => $oQuery->createNamedParameter(time(), IQueryBuilder::PARAM_INT),
            'changed_by' => $oQuery->createNamedParameter($sActor),
            'payload' => $oQuery->createNamedParameter($sPayload),
        ])->executeStatement();

        $oQuery = $this->oDb->getQueryBuilder();
        $nOldest = $oQuery->select('revision')->from(self::TABLE)
            ->where($oQuery->expr()->eq('note_id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
            ->orderBy('revision', 'DESC')->setFirstResult(self::LIMIT)->setMaxResults(1)
            ->executeQuery()->fetchOne();
        if (is_numeric($nOldest)) {
            $oQuery = $this->oDb->getQueryBuilder();
            $oQuery->delete(self::TABLE)
                ->where($oQuery->expr()->eq('note_id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
                ->andWhere($oQuery->expr()->lte('revision', $oQuery->createNamedParameter((int)$nOldest, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
        }
    }

    /**
     * @param int $nId ID autorizovaného lístečku.
     * @return array Časy a původci změn bez vlastního obsahu, pouze SQL SELECT.
     */
    public function entries(int $nId): array {
        $oQuery = $this->oDb->getQueryBuilder();
        return $oQuery->select('revision', 'changed_at', 'changed_by')->from(self::TABLE)
            ->where($oQuery->expr()->eq('note_id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
            ->orderBy('revision', 'DESC')->setMaxResults(self::LIMIT)->executeQuery()->fetchAll();
    }

    /**
     * @param int $nId ID autorizovaného lístečku.
     * @param int $nRevision Historická revize tohoto lístečku.
     * @return ?array Dřívější obsah nebo null, pouze SQL SELECT.
     */
    public function snapshot(int $nId, int $nRevision): ?array {
        $oQuery = $this->oDb->getQueryBuilder();
        $sJson = $oQuery->select('payload')->from(self::TABLE)
            ->where($oQuery->expr()->eq('note_id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('revision', $oQuery->createNamedParameter($nRevision, IQueryBuilder::PARAM_INT)))
            ->executeQuery()->fetchOne();
        return is_string($sJson) ? json_decode($sJson, true, 512, JSON_THROW_ON_ERROR) : null;
    }
}
