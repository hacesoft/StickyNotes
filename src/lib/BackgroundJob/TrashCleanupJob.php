<?php
/* 2026-12-16 / 2.0.38 – Zahrnutí šablon v koši do stejné lhůty. Legenda: o objekt, s text, n číslo, a pole, b příznak. */
/**
 * Úklid koše s ochrannou lhůtou a kontrolou revize.
 * Legenda: o objekt, a pole, n číslo, s text.
 * 2026-12-16 / 2.0.37 – omezená dávka podle výslovné volby správce.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\BackgroundJob;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Service\NoteEditorStorage;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IConfig;
use OCP\IDBConnection;

final class TrashCleanupJob extends TimedJob {
    /**
     * @param ITimeFactory $oTime Hodiny Nextcloudu.
     * @param IDBConnection $oDb Připojení aplikace.
     * @param IConfig $oConfig Nastavení správce.
     * @param NoteEditorStorage $oStorage Formátování vlastníků.
     * Nastaví hodinový interval bez souběžných běhů.
     */
    public function __construct(
        ITimeFactory $oTime,
        private IDBConnection $oDb,
        private IConfig $oConfig,
        private NoteEditorStorage $oStorage,
    ) {
        parent::__construct($oTime);
        $this->setInterval(3600);
        $this->setAllowParallelRuns(false);
    }

    /**
     * @param mixed $argument Nepoužitý argument plánovače.
     * @return void Trvale odstraní nejvýše 50 položek po lhůtě včetně navázaných dat.
     */
    protected function run($argument): void {
        $sPolicy = $this->oConfig->getAppValue(Application::APP_ID, 'trash_policy', '');
        $aPolicy = json_decode($sPolicy, true);
        $nDays = $aPolicy['days'] ?? 0;
        $nStart = $aPolicy['start'] ?? 0;
        if (!in_array($nDays, [30, 60, 90], true) || !is_int($nStart) || $nStart <= 0) {
            return;
        }
        $nCutoff = time() - $nDays * 86400;
        if ($nStart > $nCutoff) {
            return;
        }
        $oQuery = $this->oDb->getQueryBuilder();
        $aRows = $oQuery->select('id', 'owner_uid', 'revision')->from('hc_stickynotes_notes')
            ->where($oQuery->expr()->in('storage_state', $oQuery->createNamedParameter([2, 3, 5], IQueryBuilder::PARAM_INT_ARRAY)))
            ->andWhere($oQuery->expr()->lte('updated_at', $oQuery->createNamedParameter($nCutoff, IQueryBuilder::PARAM_INT)))
            ->orderBy('updated_at', 'ASC')->setMaxResults(50)->executeQuery()->fetchAll();
        foreach ($aRows as $aRow) {
            if ($this->oConfig->getAppValue(Application::APP_ID, 'trash_policy', '') !== $sPolicy) {
                return;
            }
            $this->purge($aRow, $nCutoff);
        }
    }

    /**
     * @param array $aRow Kandidát z koše.
     * @param int $nCutoff Nejpozdější povolený čas přesunu.
     * @return void Smaže celý záznam v transakci jen při shodě revize, vlastníka a stavu.
     */
    private function purge(array $aRow, int $nCutoff): void {
        $nId = (int)$aRow['id'];
        $this->oDb->beginTransaction();
        try {
            $oQuery = $this->oDb->getQueryBuilder();
            $nDeleted = $oQuery->delete('hc_stickynotes_notes')
                ->where($oQuery->expr()->eq('id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
                ->andWhere($oQuery->expr()->eq('owner_uid', $oQuery->createNamedParameter($aRow['owner_uid'])))
                ->andWhere($oQuery->expr()->eq('revision', $oQuery->createNamedParameter((int)$aRow['revision'], IQueryBuilder::PARAM_INT)))
                ->andWhere($oQuery->expr()->in('storage_state', $oQuery->createNamedParameter([2, 3, 5], IQueryBuilder::PARAM_INT_ARRAY)))
                ->andWhere($oQuery->expr()->lte('updated_at', $oQuery->createNamedParameter($nCutoff, IQueryBuilder::PARAM_INT)))
                ->executeStatement();
            if ($nDeleted === 1) {
                foreach (['hc_stickynotes_shares', 'hc_stickynotes_history'] as $sTable) {
                    $oQuery = $this->oDb->getQueryBuilder();
                    $oQuery->delete($sTable)
                        ->where($oQuery->expr()->eq('note_id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
                        ->executeStatement();
                }
                $this->oStorage->delete($aRow['owner_uid'], $nId);
            }
            $this->oDb->commit();
        } catch (\Throwable $oError) {
            $this->oDb->rollBack();
            throw $oError;
        }
    }
}
