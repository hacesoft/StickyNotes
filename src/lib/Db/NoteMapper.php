<?php
/* 2026-12-17 / 2.0.40 – Číselný parametr revize při atomickém zápisu a počty vlastníka. Legenda: o objekt, a pole, n číslo, s text, b příznak. */
/* 2026-12-16 / 2.0.39 – Kompatibilní výchozí stav opakování. o objekt, s text, a pole. */
/* 2026-12-16 / 2.0.38 – Šablony vlastníka a zápis opakování s kontrolou revize. Legenda: o objekt, s text, n číslo, a pole, b příznak. */
/* 2026-12-16 / 2.0.36 – Oddělení archivu a koše od běžných dotazů. Legenda: o objekt, s text, n číslo, a pole, b příznak. */


declare(strict_types=1);

/*
 * Datový mapper: 2026-12-16 / 2.0.35 – ACL a stránkování globálního vyhledávání.
 * 2026-12-16 / 2.0.34 – atomické porovnání a navýšení revize.
 * Legenda nových proměnných: $o objekt, $i celé číslo, $n číslo, $s řetězec, $a pole.
 */
namespace OCA\HcStickyNotes\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class NoteMapper extends QBMapper {
    public function __construct(IDBConnection $db) {
        parent::__construct($db, 'hc_stickynotes_notes', Note::class);
    }

    /**
     * Atomicky uloží změny, jen pokud se revize mezi načtením a zápisem nezměnila.
     * @param Note $oNote Upravené hodnoty poznámky.
     * @param int $iExpectedRevision Revize převzatá při otevření editoru.
     * @return bool True při právě jednom změněném řádku, jinak konflikt/neexistence.
     * Vedlejší účinek: SQL UPDATE včetně navýšení revize o 1.
     */
    public function updateIfRevision(Note $oNote, int $iExpectedRevision): bool {
        $oQuery = $this->db->getQueryBuilder();
        $oQuery->update('hc_stickynotes_notes')
            ->set('title', $oQuery->createNamedParameter($oNote->getTitle()))
            ->set('content', $oQuery->createNamedParameter($oNote->getContent()))
            ->set('color', $oQuery->createNamedParameter($oNote->getColor()))
            ->set('category_id', $oQuery->createNamedParameter($oNote->getCategoryId()))
            ->set('type', $oQuery->createNamedParameter($oNote->getType()))
            ->set('priority', $oQuery->createNamedParameter($oNote->getPriority()))
            ->set('assigned_uid', $oQuery->createNamedParameter($oNote->getAssignedUid()))
            ->set('repeat_rule', $oQuery->createNamedParameter($oNote->recurrenceRule() ?: 'none'))
            ->set('due_at', $oQuery->createNamedParameter($oNote->getDueAt()))
            ->set('completed_at', $oQuery->createNamedParameter($oNote->getCompletedAt()))
            ->set('updated_at', $oQuery->createNamedParameter($oNote->getUpdatedAt(), IQueryBuilder::PARAM_INT))
            ->set('revision', $oQuery->createNamedParameter($iExpectedRevision + 1, IQueryBuilder::PARAM_INT))
            ->where($oQuery->expr()->eq('id', $oQuery->createNamedParameter((int)$oNote->getId(), IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('storage_state', $oQuery->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('revision', $oQuery->createNamedParameter($iExpectedRevision, IQueryBuilder::PARAM_INT)));
        return $oQuery->executeStatement() === 1;
    }

    /**
     * Změní jen revizi a čas po samostatném uložení formátovaného editoru.
     * @param Note $oNote Ověřená dostupná poznámka.
     * @param int $iExpectedRevision Očekávaná revize klienta.
     * @return bool True při úspěšném compare-and-swap.
     * Vedlejší účinek: SQL UPDATE dvou sloupců.
     */
    public function touchIfRevision(Note $oNote, int $iExpectedRevision): bool {
        $oQuery = $this->db->getQueryBuilder();
        $oQuery->update('hc_stickynotes_notes')
            ->set('updated_at', $oQuery->createNamedParameter(time(), IQueryBuilder::PARAM_INT))
            ->set('revision', $oQuery->createNamedParameter($iExpectedRevision + 1, IQueryBuilder::PARAM_INT))
            ->where($oQuery->expr()->eq('id', $oQuery->createNamedParameter((int)$oNote->getId(), IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('storage_state', $oQuery->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('revision', $oQuery->createNamedParameter($iExpectedRevision, IQueryBuilder::PARAM_INT)));
        return $oQuery->executeStatement() === 1;
    }

    /**
     * Načte pouze vlastní uložené lístečky, bez přístupu přes sdílení.
     * @param string $sUid Přihlášený vlastník.
     * @param string $sFolder Archiv, šablony nebo koš.
     * @return Note[] Výsledek jediného SELECT bez zápisu.
     */
    public function storedForOwner(string $sUid, string $sFolder): array {
        if ($sUid === '' || !in_array($sFolder, ['archive', 'trash', 'templates'], true)) {
            return [];
        }
        $aStates = match ($sFolder) {
            'archive' => [1],
            'templates' => [4],
            'trash' => [2, 3, 5],
        };
        $oQuery = $this->db->getQueryBuilder();
        $oQuery->select('*')->from('hc_stickynotes_notes')
            ->where($oQuery->expr()->eq('owner_uid', $oQuery->createNamedParameter($sUid)))
            ->andWhere($oQuery->expr()->in('storage_state', $oQuery->createNamedParameter($aStates, IQueryBuilder::PARAM_INT_ARRAY)))
            ->orderBy('updated_at', 'DESC')
            ->addOrderBy('id', 'DESC');
        return $this->findEntities($oQuery);
    }

    /**
     * Přesune lísteček jedním podmíněným UPDATE bez změny obsahu či sdílení.
     * @param int $nId ID lístečku.
     * @param string $sUid UID přihlášeného vlastníka.
     * @param int $nRevision Revize zobrazená klientovi.
     * @param string $sAction Povolený přechod mezi umístěními.
     * @return bool Zda byl změněn jeden řádek a zvýšena revize.
     */
    public function moveIfRevision(int $nId, string $sUid, int $nRevision, string $sAction): bool {
        // 0 běžný, 1 archiv, 2 koš z běžných, 3 koš z archivu, 4 šablona, 5 šablona v koši.
        $aMoves = [
            'archive' => [0, 1],
            'unarchive' => [1, 0],
            'trash' => [0, 2],
            'trashArchived' => [1, 3],
            'restore' => [2, 0],
            'restoreArchived' => [3, 1],
            'trashTemplate' => [4, 5],
            'restoreTemplate' => [5, 4],
        ];
        if ($sUid === '' || !isset($aMoves[$sAction])) {
            return false;
        }
        [$nFrom, $nTo] = $aMoves[$sAction];
        $oQuery = $this->db->getQueryBuilder();
        $oQuery->update('hc_stickynotes_notes')
            ->set('storage_state', $oQuery->createNamedParameter($nTo, IQueryBuilder::PARAM_INT))
            ->set('updated_at', $oQuery->createNamedParameter(time(), IQueryBuilder::PARAM_INT))
            ->set('revision', $oQuery->createNamedParameter($nRevision + 1, IQueryBuilder::PARAM_INT))
            ->where($oQuery->expr()->eq('id', $oQuery->createNamedParameter($nId, IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('owner_uid', $oQuery->createNamedParameter($sUid)))
            ->andWhere($oQuery->expr()->eq('storage_state', $oQuery->createNamedParameter($nFrom, IQueryBuilder::PARAM_INT)))
            ->andWhere($oQuery->expr()->eq('revision', $oQuery->createNamedParameter($nRevision, IQueryBuilder::PARAM_INT)));
        return $oQuery->executeStatement() === 1;
    }

    /**
     * @param int $id ID lístečku.
     * @param string $uid Uživatel.
     * @param array $groupIds Jeho skupiny.
     * @return Note Dostupný běžný lísteček, pouze čtení DB.
     */
    public function findForUser(int $id, string $uid, array $groupIds = []): Note {
        $qb = $this->db->getQueryBuilder();
        $access = $qb->expr()->orX(
            $qb->expr()->eq('n.owner_uid', $qb->createNamedParameter($uid)),
            $qb->expr()->eq('n.assigned_uid', $qb->createNamedParameter($uid)),
            $qb->expr()->andX(
                $qb->expr()->eq('s.share_type', $qb->createNamedParameter('user')),
                $qb->expr()->eq('s.share_with', $qb->createNamedParameter($uid))
            )
        );
        if ($groupIds !== []) {
            $access->add($qb->expr()->andX(
                $qb->expr()->eq('s.share_type', $qb->createNamedParameter('group')),
                $qb->expr()->in('s.share_with', $qb->createNamedParameter($groupIds, IQueryBuilder::PARAM_STR_ARRAY))
            ));
            $access->add($qb->expr()->in('n.assigned_uid', $qb->createNamedParameter(
                array_map(static fn (string $gid): string => 'group:' . $gid, $groupIds),
                IQueryBuilder::PARAM_STR_ARRAY
            )));
        }
        $qb->selectDistinct('n.*')
            ->from('hc_stickynotes_notes', 'n')
            ->leftJoin('n', 'hc_stickynotes_shares', 's', $qb->expr()->eq('s.note_id', 'n.id'))
            ->where($qb->expr()->eq('n.id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('n.storage_state', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->andWhere($access);
        return $this->findEntity($qb);
    }

    public function canEdit(Note $note, string $uid, array $groupIds = []): bool {
        if ($note->getOwnerUid() === $uid || $note->getAssignedUid() === $uid
            || in_array($note->getAssignedUid(), array_map(static fn (string $gid): string => 'group:' . $gid, $groupIds), true)) {
            return true;
        }
        $qb = $this->db->getQueryBuilder();
        $access = $qb->expr()->orX($qb->expr()->andX(
            $qb->expr()->eq('share_type', $qb->createNamedParameter('user')),
            $qb->expr()->eq('share_with', $qb->createNamedParameter($uid))
        ));
        if ($groupIds !== []) {
            $access->add($qb->expr()->andX(
                $qb->expr()->eq('share_type', $qb->createNamedParameter('group')),
                $qb->expr()->in('share_with', $qb->createNamedParameter($groupIds, IQueryBuilder::PARAM_STR_ARRAY))
            ));
        }
        $qb->select('id')->from('hc_stickynotes_shares')
            ->where($qb->expr()->eq('note_id', $qb->createNamedParameter((int)$note->getId(), IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->in('permission', $qb->createNamedParameter(['edit', 'assign'], IQueryBuilder::PARAM_STR_ARRAY)))
            ->andWhere($access)->setMaxResults(1);
        return $qb->executeQuery()->fetchOne() !== false;
    }

    /**
     * @param string $uid Uživatel.
     * @param array $groupIds Jeho skupiny.
     * @return Note[] Běžné lístečky podle přístupových práv, pouze SELECT.
     */
    public function findAllForUser(string $uid, array $groupIds = []): array {
        $qb = $this->db->getQueryBuilder();
        $or = $qb->expr()->orX(
            $qb->expr()->eq('n.owner_uid', $qb->createNamedParameter($uid)),
            $qb->expr()->eq('n.assigned_uid', $qb->createNamedParameter($uid)),
            $qb->expr()->andX(
                $qb->expr()->eq('s.share_type', $qb->createNamedParameter('user')),
                $qb->expr()->eq('s.share_with', $qb->createNamedParameter($uid))
            )
        );
        if ($groupIds !== []) {
            $or->add($qb->expr()->andX(
                $qb->expr()->eq('s.share_type', $qb->createNamedParameter('group')),
                $qb->expr()->in('s.share_with', $qb->createNamedParameter($groupIds, IQueryBuilder::PARAM_STR_ARRAY))
            ));
            $assignedGroups = array_map(static fn (string $gid): string => 'group:' . $gid, $groupIds);
            $or->add($qb->expr()->in(
                'n.assigned_uid',
                $qb->createNamedParameter($assignedGroups, IQueryBuilder::PARAM_STR_ARRAY)
            ));
        }
        $qb->selectDistinct('n.*')
            ->from('hc_stickynotes_notes', 'n')
            ->leftJoin('n', 'hc_stickynotes_shares', 's', $qb->expr()->eq('s.note_id', 'n.id'))
            ->where($or)
            ->andWhere($qb->expr()->eq('n.storage_state', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->orderBy('n.updated_at', 'DESC');
        return $this->findEntities($qb);
    }

    /**
     * Hledá titulky a prostý obsah jen v poznámkách dostupných zadanému uživateli.
     * @param string $sUid ID přihlášeného uživatele.
     * @param array $aGroupIds Skupiny aktuálního uživatele (nikoli hodnoty od klienta).
     * @param string $sTerm Hledaný výraz; znakům LIKE odstraní význam wildcard.
     * @param int $nLimit Horní limit vrácených položek.
     * @param int $nOffset Odsazení stránkovaného hledání.
     * @return array<Note> Jen autorizované shody s deterministickým pořadím.
     * Vedlejší účinky: pouze SQL SELECT; žádná změna poznámek ani sdílení.
     */
    public function searchForUser(string $sUid, array $aGroupIds, string $sTerm, int $nLimit, int $nOffset = 0): array {
        $oQuery = $this->db->getQueryBuilder();
        $oAccess = $oQuery->expr()->orX(
            $oQuery->expr()->eq('n.owner_uid', $oQuery->createNamedParameter($sUid)),
            $oQuery->expr()->eq('n.assigned_uid', $oQuery->createNamedParameter($sUid)),
            $oQuery->expr()->andX(
                $oQuery->expr()->eq('s.share_type', $oQuery->createNamedParameter('user')),
                $oQuery->expr()->eq('s.share_with', $oQuery->createNamedParameter($sUid))
            )
        );
        if ($aGroupIds !== []) {
            $oQueryGroups = array_map(static fn (string $sGroup): string => 'group:' . $sGroup, $aGroupIds);
            $oAccess->add($oQuery->expr()->in('n.assigned_uid', $oQuery->createNamedParameter(
                $oQueryGroups, IQueryBuilder::PARAM_STR_ARRAY
            )));
            $oAccess->add($oQuery->expr()->andX(
                $oQuery->expr()->eq('s.share_type', $oQuery->createNamedParameter('group')),
                $oQuery->expr()->in('s.share_with', $oQuery->createNamedParameter(
                    $aGroupIds, IQueryBuilder::PARAM_STR_ARRAY
                ))
            ));
        }

        // Ošetření SQL LIKE je důležité: znak % nebo _ z dotazu není wildcard.
        $sPattern = '%' . $this->db->escapeLikeParameter($sTerm) . '%';
        $oTerm = $oQuery->expr()->orX(
            $oQuery->expr()->like('n.title', $oQuery->createNamedParameter($sPattern)),
            $oQuery->expr()->like('n.content', $oQuery->createNamedParameter($sPattern))
        );
        $oQuery->selectDistinct('n.*')
            ->from('hc_stickynotes_notes', 'n')
            ->leftJoin('n', 'hc_stickynotes_shares', 's', $oQuery->expr()->eq('s.note_id', 'n.id'))
            ->where($oAccess)
            ->andWhere($oQuery->expr()->eq('n.storage_state', $oQuery->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->andWhere($oTerm)
            ->orderBy('n.updated_at', 'DESC')
            ->addOrderBy('n.id', 'DESC')
            ->setFirstResult(max(0, $nOffset))
            ->setMaxResults(max(1, min(51, $nLimit)));
        return $this->findEntities($oQuery);
    }

    /**
     * @param int $timestamp Mezní čas připomínky.
     * @return Note[] Nedokončené běžné úkoly, pouze SELECT.
     */
    public function findPendingDueBefore(int $timestamp): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from('hc_stickynotes_notes')
            ->where($qb->expr()->eq('type', $qb->createNamedParameter('task')))
            ->andWhere($qb->expr()->eq('storage_state', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->isNull('completed_at'))
            ->andWhere($qb->expr()->isNotNull('due_at'))
            ->andWhere($qb->expr()->lte('due_at', $qb->createNamedParameter($timestamp, IQueryBuilder::PARAM_INT)))
            ->orderBy('due_at', 'ASC');
        return $this->findEntities($qb);
    }

    /**
     * @param string $sUid Identita vlastníka z relace.
     * @param array $aIds Neprázdný seznam ověřených ID.
     * @return Note[] Vlastní lístečky v pevném pořadí pro dávku, pouze SQL SELECT.
     */
    public function selectedForOwner(string $sUid, array $aIds): array {
        $oQuery = $this->db->getQueryBuilder();
        $oQuery->select('*')->from('hc_stickynotes_notes')
            ->where($oQuery->expr()->eq('owner_uid', $oQuery->createNamedParameter($sUid)))
            ->andWhere($oQuery->expr()->in('id', $oQuery->createNamedParameter($aIds, IQueryBuilder::PARAM_INT_ARRAY)))
            ->orderBy('id', 'ASC');
        return $this->findEntities($oQuery);
    }

    // ------------------------------------------------------------------------
    /**
     * @param string $sUid Přihlášený vlastník.
     * @return array Počty podle složky a kategorie. Čte pouze stav a ID kategorie.
     */
    public function folderCounts(string $sUid): array {
        $aCounts = ['archive' => [0], 'templates' => [0], 'trash' => [0]];
        if ($sUid === '') {
            return $aCounts;
        }
        $oQuery = $this->db->getQueryBuilder();
        $oResult = $oQuery->select('storage_state', 'category_id')->from('hc_stickynotes_notes')
            ->where($oQuery->expr()->eq('owner_uid', $oQuery->createNamedParameter($sUid)))
            ->andWhere($oQuery->expr()->in('storage_state', $oQuery->createNamedParameter([1, 2, 3, 4, 5], IQueryBuilder::PARAM_INT_ARRAY)))
            ->executeQuery();
        try {
            while ($aRow = $oResult->fetch()) {
                $sFolder = match ((int)$aRow['storage_state']) {
                    1 => 'archive',
                    4 => 'templates',
                    default => 'trash',
                };
                ++$aCounts[$sFolder][0];
                $nCategory = (int)$aRow['category_id'];
                if ($nCategory > 0) {
                    $aCounts[$sFolder][$nCategory] = ($aCounts[$sFolder][$nCategory] ?? 0) + 1;
                }
            }
        } finally {
            $oResult->closeCursor();
        }
        return $aCounts;
    }
}
