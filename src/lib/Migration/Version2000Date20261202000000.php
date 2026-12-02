<?php
/**
 * Hacesoft Sticky Notes database schema migration.
 * Hungarian notation: $o object, $a array, $s string, $i integer, $b boolean, $fn callback.
 * History:
 *   2.0.27 (2026-12-02) - introduced additive native Nextcloud migration.
 *   2.0.29 (2026-12-02) - explicit schema operations for CP21 static analysis.
 *
 * The table, column, index and default contracts are unchanged from 2.0.28.
 * No DROP, TRUNCATE, RENAME, user-data modification or implicit recreation of lost tables.
 */
declare(strict_types=1);

namespace OCA\HcStickyNotes\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\Migration\Attributes\CreateTable;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use RuntimeException;

#[CreateTable(table: 'hc_stickynotes_notes', description: 'Private and shared sticky notes')]
#[CreateTable(table: 'hc_stickynotes_shares', description: 'Note access grants and assignments')]
#[CreateTable(table: 'hc_stickynotes_categories', description: 'Personal and shared note categories')]
#[CreateTable(table: 'hc_stickynotes_category_shares', description: 'Category sharing grants')]
final class Version2000Date20261202000000 extends SimpleMigrationStep {
    /**
     * @brief Inject standard Nextcloud configuration and database services.
     * @param IConfig $oConfig Global and app configuration reader.
     * @param IDBConnection $oDb Connection used only for legacy-table detection.
     */
    public function __construct(
        private IConfig $oConfig,
        private IDBConnection $oDb,
    ) {
    }

    /**
     * @brief Add only missing schema parts without changing existing user records.
     * @param IOutput $oOutput Nextcloud migration output.
     * @param Closure $fnSchemaClosure Factory for a prefix-aware schema wrapper.
     * @param array $aOptions Migration options passed by Nextcloud.
     * @return ?ISchemaWrapper The updated schema definition.
     */
    public function changeSchema(IOutput $oOutput, Closure $fnSchemaClosure, array $aOptions): ?ISchemaWrapper {
        /** @var ISchemaWrapper $oSchema */
        $oSchema = $fnSchemaClosure();

        // Deliberately use literal table names: Publisher CP21 must be able to
        // inspect every table operation without executing arbitrary PHP code.
        $aPresent = [
            'hc_stickynotes_notes' => $oSchema->hasTable('hc_stickynotes_notes'),
            'hc_stickynotes_shares' => $oSchema->hasTable('hc_stickynotes_shares'),
            'hc_stickynotes_categories' => $oSchema->hasTable('hc_stickynotes_categories'),
            'hc_stickynotes_category_shares' => $oSchema->hasTable('hc_stickynotes_category_shares'),
        ];
        $iExisting = count(array_filter($aPresent));
        if ($iExisting > 0 && $iExisting !== 4) {
            throw new RuntimeException(
                'Sticky Notes schema is incomplete (' . $iExisting . '/4 tables). '
                . 'Missing tables must be recovered from backup, not replaced with empty ones.'
            );
        }
        if ($iExisting === 0) {
            if ($this->oConfig->getAppValue('hc_stickynotes', 'schema_integrity_verified', '0') === '1') {
                throw new RuntimeException(
                    'Previously verified Sticky Notes tables disappeared; restore database backup.'
                );
            }
            foreach (['notes', 'shares', 'categories', 'category_shares'] as $sSuffix) {
                if ($this->oDb->tableExists('stickynotes_' . $sSuffix)) {
                    throw new RuntimeException(
                        'Legacy stickynotes_* table exists; refusing to create empty replacement tables.'
                    );
                }
            }
        }

        // hc_stickynotes_notes: literal, prefix-aware Nextcloud schema operations.
        $bNew = !$aPresent['hc_stickynotes_notes'];
        $oTable = $bNew
            ? $oSchema->createTable('hc_stickynotes_notes')
            : $oSchema->getTable('hc_stickynotes_notes');
        if (!$oTable->hasColumn('id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_notes.id');
            }
            $oTable->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('owner_uid')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_notes.owner_uid');
            }
            $oTable->addColumn('owner_uid', 'string', ['notnull' => true, 'length' => 64]);
        }
        if (!$oTable->hasColumn('title')) {
            $oTable->addColumn('title', 'string', ['notnull' => true, 'length' => 255, 'default' => '']);
        }
        if (!$oTable->hasColumn('content')) {
            $oTable->addColumn('content', 'text', ['notnull' => true, 'default' => '']);
        }
        if (!$oTable->hasColumn('color')) {
            $oTable->addColumn('color', 'string', ['notnull' => true, 'length' => 20, 'default' => '#4f86f7']);
        }
        if (!$oTable->hasColumn('category_id')) {
            $oTable->addColumn('category_id', 'bigint', ['notnull' => false, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('type')) {
            $oTable->addColumn('type', 'string', ['notnull' => true, 'length' => 20, 'default' => 'note']);
        }
        if (!$oTable->hasColumn('priority')) {
            $oTable->addColumn('priority', 'string', ['notnull' => true, 'length' => 20, 'default' => 'normal']);
        }
        if (!$oTable->hasColumn('assigned_uid')) {
            $oTable->addColumn('assigned_uid', 'string', ['notnull' => false, 'length' => 64]);
        }
        if (!$oTable->hasColumn('due_at')) {
            $oTable->addColumn('due_at', 'bigint', ['notnull' => false]);
        }
        if (!$oTable->hasColumn('completed_at')) {
            $oTable->addColumn('completed_at', 'bigint', ['notnull' => false]);
        }
        if (!$oTable->hasColumn('created_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_notes.created_at');
            }
            $oTable->addColumn('created_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasColumn('updated_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_notes.updated_at');
            }
            $oTable->addColumn('updated_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasPrimaryKey()) {
            if (!$bNew) {
                throw new RuntimeException('Missing primary key hc_stickynotes_notes; manual recovery required.');
            }
            $oTable->setPrimaryKey(['id']);
        }
        if (!$oTable->hasIndex('hc_stickynotes_owner_idx')) {
            $oTable->addIndex(['owner_uid'], 'hc_stickynotes_owner_idx');
        }
        if (!$oTable->hasIndex('hc_stickynotes_assigned_idx')) {
            $oTable->addIndex(['assigned_uid'], 'hc_stickynotes_assigned_idx');
        }
        if (!$oTable->hasIndex('hc_stickynotes_category_idx')) {
            $oTable->addIndex(['category_id'], 'hc_stickynotes_category_idx');
        }

        // hc_stickynotes_shares: literal, prefix-aware Nextcloud schema operations.
        $bNew = !$aPresent['hc_stickynotes_shares'];
        $oTable = $bNew
            ? $oSchema->createTable('hc_stickynotes_shares')
            : $oSchema->getTable('hc_stickynotes_shares');
        if (!$oTable->hasColumn('id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_shares.id');
            }
            $oTable->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('note_id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_shares.note_id');
            }
            $oTable->addColumn('note_id', 'bigint', ['notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('share_type')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_shares.share_type');
            }
            $oTable->addColumn('share_type', 'string', ['notnull' => true, 'length' => 16]);
        }
        if (!$oTable->hasColumn('share_with')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_shares.share_with');
            }
            $oTable->addColumn('share_with', 'string', ['notnull' => true, 'length' => 64]);
        }
        if (!$oTable->hasColumn('permission')) {
            $oTable->addColumn('permission', 'string', ['notnull' => true, 'length' => 16, 'default' => 'view']);
        }
        if (!$oTable->hasColumn('created_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_shares.created_at');
            }
            $oTable->addColumn('created_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasPrimaryKey()) {
            if (!$bNew) {
                throw new RuntimeException('Missing primary key hc_stickynotes_shares; manual recovery required.');
            }
            $oTable->setPrimaryKey(['id']);
        }
        if (!$oTable->hasIndex('hc_stickynotes_share_note_idx')) {
            $oTable->addIndex(['note_id'], 'hc_stickynotes_share_note_idx');
        }
        if (!$oTable->hasIndex('hc_stickynotes_share_target_idx')) {
            $oTable->addIndex(['share_type', 'share_with'], 'hc_stickynotes_share_target_idx');
        }

        // hc_stickynotes_categories: literal, prefix-aware Nextcloud schema operations.
        $bNew = !$aPresent['hc_stickynotes_categories'];
        $oTable = $bNew
            ? $oSchema->createTable('hc_stickynotes_categories')
            : $oSchema->getTable('hc_stickynotes_categories');
        if (!$oTable->hasColumn('id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_categories.id');
            }
            $oTable->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('owner_uid')) {
            $oTable->addColumn('owner_uid', 'string', ['notnull' => false, 'length' => 64]);
        }
        if (!$oTable->hasColumn('name')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_categories.name');
            }
            $oTable->addColumn('name', 'string', ['notnull' => true, 'length' => 100]);
        }
        if (!$oTable->hasColumn('color')) {
            $oTable->addColumn('color', 'string', ['notnull' => true, 'length' => 20, 'default' => '#4f86f7']);
        }
        if (!$oTable->hasColumn('icon')) {
            $oTable->addColumn('icon', 'string', ['notnull' => true, 'length' => 32, 'default' => '']);
        }
        if (!$oTable->hasColumn('is_system')) {
            $oTable->addColumn('is_system', 'boolean', ['notnull' => true, 'default' => false]);
        }
        if (!$oTable->hasColumn('created_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_categories.created_at');
            }
            $oTable->addColumn('created_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasColumn('updated_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_categories.updated_at');
            }
            $oTable->addColumn('updated_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasPrimaryKey()) {
            if (!$bNew) {
                throw new RuntimeException('Missing primary key hc_stickynotes_categories; manual recovery required.');
            }
            $oTable->setPrimaryKey(['id']);
        }
        if (!$oTable->hasIndex('hc_stickynotes_cat_owner_idx')) {
            $oTable->addIndex(['owner_uid'], 'hc_stickynotes_cat_owner_idx');
        }

        // hc_stickynotes_category_shares: literal, prefix-aware Nextcloud schema operations.
        $bNew = !$aPresent['hc_stickynotes_category_shares'];
        $oTable = $bNew
            ? $oSchema->createTable('hc_stickynotes_category_shares')
            : $oSchema->getTable('hc_stickynotes_category_shares');
        if (!$oTable->hasColumn('id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_category_shares.id');
            }
            $oTable->addColumn('id', 'bigint', ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('category_id')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_category_shares.category_id');
            }
            $oTable->addColumn('category_id', 'bigint', ['notnull' => true, 'unsigned' => true]);
        }
        if (!$oTable->hasColumn('share_type')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_category_shares.share_type');
            }
            $oTable->addColumn('share_type', 'string', ['notnull' => true, 'length' => 16]);
        }
        if (!$oTable->hasColumn('share_with')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_category_shares.share_with');
            }
            $oTable->addColumn('share_with', 'string', ['notnull' => true, 'length' => 64]);
        }
        if (!$oTable->hasColumn('created_at')) {
            if (!$bNew) {
                throw new RuntimeException('Unsafe missing mandatory column hc_stickynotes_category_shares.created_at');
            }
            $oTable->addColumn('created_at', 'bigint', ['notnull' => true]);
        }
        if (!$oTable->hasPrimaryKey()) {
            if (!$bNew) {
                throw new RuntimeException('Missing primary key hc_stickynotes_category_shares; manual recovery required.');
            }
            $oTable->setPrimaryKey(['id']);
        }
        if (!$oTable->hasIndex('hc_stickynotes_catshare_cat_idx')) {
            $oTable->addIndex(['category_id'], 'hc_stickynotes_catshare_cat_idx');
        }

        return $oSchema;
    }
}
