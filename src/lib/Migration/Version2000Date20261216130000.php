<?php
/**
 * Nativní aditivní migrace historie obsahu.
 * Legenda: $o objekt, $fn callback vracející schéma, $a pole.
 * Historie: 2026-12-16 / 2.0.37 – samostatná tabulka historie.
 * Nikdy nesmazat ani nepřetvořit existující tabulku nebo uživatelské údaje.
 */

declare(strict_types=1);

namespace OCA\HcStickyNotes\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use RuntimeException;

final class Version2000Date20261216130000 extends SimpleMigrationStep {
    /**
     * Bezpečně přidá úložiště historie.
     * @param IOutput $oOutput Diagnostika migračního procesu.
     * @param Closure $fnSchemaClosure Factory prefix-aware schématu Nextcloudu.
     * @param array $aOptions Nastavení migrace od Nextcloudu.
     * @return ?ISchemaWrapper Nové schéma nebo null, pokud není nutná změna.
     * Vedlejší účinek: přidání tabulky se zachováním všech záznamů.
     */
    public function changeSchema(IOutput $oOutput, Closure $fnSchemaClosure, array $aOptions): ?ISchemaWrapper {
        /** @var ISchemaWrapper $oSchema */
        $oSchema = $fnSchemaClosure();
        if (!$oSchema->hasTable('hc_stickynotes_notes')) {
            throw new RuntimeException('Missing Sticky Notes notes table; restore database backup before migration.');
        }
        if ($oSchema->hasTable('hc_stickynotes_history')) {
            return null;
        }
        $oTable = $oSchema->createTable('hc_stickynotes_history');
        $oTable->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
        $oTable->addColumn('note_id', 'bigint', ['notnull' => true, 'unsigned' => true]);
        $oTable->addColumn('revision', 'integer', ['notnull' => true, 'unsigned' => true]);
        $oTable->addColumn('changed_at', 'bigint', ['notnull' => true]);
        $oTable->addColumn('changed_by', 'string', ['notnull' => true, 'length' => 64]);
        $oTable->addColumn('payload', 'text', ['notnull' => true]);
        $oTable->setPrimaryKey(['id']);
        $oTable->addUniqueIndex(['note_id', 'revision'], 'hc_sn_hist_rev');
        return $oSchema;
    }
}
