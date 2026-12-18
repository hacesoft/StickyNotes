<?php
/**
 * Nativní aditivní migrace umístění lístečku.
 * Legenda: $o objekt, $fn callback vracející schéma, $a pole.
 * Historie: 2026-12-16 / 2.0.36 – umístění mimo stav dokončení.
 * Nikdy nesmazat ani nepřetvořit existující tabulku nebo uživatelské údaje.
 */

declare(strict_types=1);

namespace OCA\HcStickyNotes\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use RuntimeException;

final class Version2000Date20261216120000 extends SimpleMigrationStep {
    /**
     * Bezpečně doplní výchozí umístění stávajícím i novým lístečkům.
     * @param IOutput $oOutput Diagnostika migračního procesu.
     * @param Closure $fnSchemaClosure Factory prefix-aware schématu Nextcloudu.
     * @param array $aOptions Nastavení migrace od Nextcloudu.
     * @return ?ISchemaWrapper Nové schéma nebo null, pokud není nutná změna.
     * Vedlejší účinek: přidání jediného sloupce se zachováním všech záznamů.
     */
    public function changeSchema(IOutput $oOutput, Closure $fnSchemaClosure, array $aOptions): ?ISchemaWrapper {
        /** @var ISchemaWrapper $oSchema */
        $oSchema = $fnSchemaClosure();
        if (!$oSchema->hasTable('hc_stickynotes_notes')) {
            throw new RuntimeException('Missing Sticky Notes notes table; restore database backup before migration.');
        }
        $oTable = $oSchema->getTable('hc_stickynotes_notes');
        if ($oTable->hasColumn('storage_state')) {
            return null;
        }
        $oTable->addColumn('storage_state', 'integer', [
            'notnull' => true,
            'unsigned' => true,
            'default' => 0,
        ]);
        return $oSchema;
    }
}
