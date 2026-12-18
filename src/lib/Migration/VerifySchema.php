<?php
/* 2026-12-16 / 2.0.39 – Kompatibilní výchozí stav opakování. o objekt, s text, a pole. */
/* 2026-12-16 / 2.0.38 – Kontrola pravidla opakování. Legenda: o objekt, s text, n číslo, a pole, b příznak. */
/* 2026-12-16 / 2.0.37 – Kontrola tabulky historie a unikátního indexu. Legenda: o objekt, s text, n číslo, a pole. */
/* 2026-12-16 / 2.0.36 – Kontrola umístění a revize pouze u lístečků. Legenda: o objekt, s text, n číslo, a pole, b příznak. */

/**
 * Verify database structure after install/update and on maintenance:repair.
 * Hungarian notation: $o object, $a array, $s string, $i integer, $b boolean.
 * History: 2.0.34 (2026-12-16) - verify additive optimistic-lock revision field.
 * History: 2.0.27 (2026-12-02) - native idempotent schema verification.
 * Never delete any table, column, index or user row.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Migration;

use OCP\IConfig;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use RuntimeException;

class VerifySchema implements IRepairStep {
    private const TABLES = ['hc_stickynotes_history' => [
        'columns' => [
            'id' => ['bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]],
            'note_id' => ['bigint', ['notnull' => true, 'unsigned' => true]],
            'revision' => ['integer', ['notnull' => true, 'unsigned' => true]],
            'changed_at' => ['bigint', ['notnull' => true]],
            'changed_by' => ['string', ['notnull' => true, 'length' => 64]],
            'payload' => ['text', ['notnull' => true]],
        ],
        'indexes' => ['hc_sn_hist_rev' => ['note_id', 'revision']],
    ], 'hc_stickynotes_notes' => ['columns' => ['id' => ['bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]], 'owner_uid' => ['string', ['notnull' => true, 'length' => 64]], 'title' => ['string', ['notnull' => true, 'length' => 255, 'default' => '']], 'content' => ['text', ['notnull' => true, 'default' => '']], 'color' => ['string', ['notnull' => true, 'length' => 20, 'default' => '#4f86f7']], 'category_id' => ['bigint', ['notnull' => false, 'unsigned' => true]], 'type' => ['string', ['notnull' => true, 'length' => 20, 'default' => 'note']], 'priority' => ['string', ['notnull' => true, 'length' => 20, 'default' => 'normal']], 'assigned_uid' => ['string', ['notnull' => false, 'length' => 64]], 'due_at' => ['bigint', ['notnull' => false]], 'completed_at' => ['bigint', ['notnull' => false]], 'created_at' => ['bigint', ['notnull' => true]], 'updated_at' => ['bigint', ['notnull' => true]], 'revision' => ['integer', ['notnull' => true, 'unsigned' => true, 'default' => 1]], 'repeat_rule' => ['string', ['notnull' => true, 'length' => 128, 'default' => 'none']], 'storage_state' => ['integer', ['notnull' => true, 'unsigned' => true, 'default' => 0]]], 'indexes' => ['hc_stickynotes_owner_idx' => ['owner_uid'], 'hc_stickynotes_assigned_idx' => ['assigned_uid'], 'hc_stickynotes_category_idx' => ['category_id']]], 'hc_stickynotes_shares' => ['columns' => ['id' => ['bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]], 'note_id' => ['bigint', ['notnull' => true, 'unsigned' => true]], 'share_type' => ['string', ['notnull' => true, 'length' => 16]], 'share_with' => ['string', ['notnull' => true, 'length' => 64]], 'permission' => ['string', ['notnull' => true, 'length' => 16, 'default' => 'view']], 'created_at' => ['bigint', ['notnull' => true]]], 'indexes' => ['hc_stickynotes_share_note_idx' => ['note_id'], 'hc_stickynotes_share_target_idx' => ['share_type', 'share_with']]], 'hc_stickynotes_categories' => ['columns' => ['id' => ['bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]], 'owner_uid' => ['string', ['notnull' => false, 'length' => 64]], 'name' => ['string', ['notnull' => true, 'length' => 100]], 'color' => ['string', ['notnull' => true, 'length' => 20, 'default' => '#4f86f7']], 'icon' => ['string', ['notnull' => true, 'length' => 32, 'default' => '']], 'is_system' => ['boolean', ['notnull' => true, 'default' => false]], 'created_at' => ['bigint', ['notnull' => true]], 'updated_at' => ['bigint', ['notnull' => true]]], 'indexes' => ['hc_stickynotes_cat_owner_idx' => ['owner_uid']]], 'hc_stickynotes_category_shares' => ['columns' => ['id' => ['bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]], 'category_id' => ['bigint', ['notnull' => true, 'unsigned' => true]], 'share_type' => ['string', ['notnull' => true, 'length' => 16]], 'share_with' => ['string', ['notnull' => true, 'length' => 64]], 'created_at' => ['bigint', ['notnull' => true]]], 'indexes' => ['hc_stickynotes_catshare_cat_idx' => ['category_id']]]];

    public function __construct(
        private IDBConnection $oDb,
        private IConfig $oConfig,
    ) {
    }

    /** Describe the repair step in OCC output. */
    public function getName(): string {
        return 'Verify Hacesoft Sticky Notes database schema without data loss';
    }

    /**
     * Verify tables, columns, primary keys and indexes against a fresh snapshot.
     * Repair ONLY missing indexes and safely additive nullable/default columns.
     * Missing tables, keys and unsafe columns require manual diagnosis.
     */
    public function run(IOutput $oOutput): void {
        $sPrefix = (string) $this->oConfig->getSystemValue('dbtableprefix', 'oc_');
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $sPrefix)) {
            throw new RuntimeException('Invalid Nextcloud database table prefix.');
        }
        $oSchema = $this->oDb->createSchema();
        $bChange = false;
        foreach (self::TABLES as $sLogical => $aDefinition) {
            $sPhysical = $sPrefix . $sLogical;
            if (!$oSchema->hasTable($sPhysical)) {
                throw new RuntimeException('Missing Sticky Notes table: ' . $sPhysical . '; database backup verification required.');
            }
            $oTable = $oSchema->getTable($sPhysical);
            if (!$oTable->hasPrimaryKey()) {
                throw new RuntimeException('Missing primary key: ' . $sPhysical);
            }
            foreach ($aDefinition['columns'] as $sColumn => $aColumn) {
                if (!$oTable->hasColumn($sColumn)) {
                    $aOptions = $aColumn[1];
                    if ($sColumn === 'id'
                        || (!array_key_exists('default', $aOptions)
                            && ($aOptions['notnull'] ?? false))) {
                        throw new RuntimeException('Unsafe missing mandatory column: ' . $sPhysical . '.' . $sColumn);
                    }
                    $oTable->addColumn($sColumn, $aColumn[0], $aOptions);
                    $bChange = true;
                }
            }
            foreach ($aDefinition['indexes'] as $sIndex => $aColumns) {
                if (!$oTable->hasIndex($sIndex)) {
                    if ($sIndex === 'hc_sn_hist_rev') {
                        $oTable->addUniqueIndex($aColumns, $sIndex);
                    } else {
                        $oTable->addIndex($aColumns, $sIndex);
                    }
                    $bChange = true;
                }
            }
        }
        if ($bChange) {
            $this->oDb->migrateToSchema($oSchema);
        }
        // Always verify against DB state freshly read after any repair.
        $oVerified = $this->oDb->createSchema();
        foreach (self::TABLES as $sLogical => $aDefinition) {
            $sPhysical = $sPrefix . $sLogical;
            if (!$oVerified->hasTable($sPhysical)) {
                throw new RuntimeException('Database table verification failed: ' . $sPhysical);
            }
            $oTable = $oVerified->getTable($sPhysical);
            if (!$oTable->hasPrimaryKey()) {
                throw new RuntimeException('Database primary key verification failed: ' . $sPhysical);
            }
            foreach (array_keys($aDefinition['columns']) as $sColumn) {
                if (!$oTable->hasColumn($sColumn)) {
                    throw new RuntimeException('Database column verification failed: ' . $sPhysical . '.' . $sColumn);
                }
            }
            foreach (array_keys($aDefinition['indexes']) as $sIndex) {
                if (!$oTable->hasIndex($sIndex)) {
                    throw new RuntimeException('Database index verification failed: ' . $sPhysical . '.' . $sIndex);
                }
            }
        }
        $this->oConfig->setAppValue('hc_stickynotes', 'schema_integrity_verified', '1');
        $oOutput->info('Sticky Notes database schema verified: 5 tables, existing data preserved.');
    }
}
