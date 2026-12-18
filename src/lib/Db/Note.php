<?php
/* 2026-12-16 / 2.0.39 – Kompatibilní výchozí stav opakování. o objekt, s text, a pole. */
/* 2026-12-16 / 2.0.38 – Uložení kalendářního pravidla. Legenda: o objekt, s text, n číslo, a pole, b příznak. */
/* 2026-12-16 / 2.0.36 – Mapování umístění lístečku. Legenda: o objekt, s text, n číslo, a pole, b příznak. */


declare(strict_types=1);

/*
 * Model poznámky: 2.0.34 / 2026-12-16 – monotónní revize pro souběžné úpravy.
 * Legenda nových proměnných: žádné; datová pole jsou veřejným ORM kontraktem Nextcloudu.
 */
namespace OCA\HcStickyNotes\Db;

use OCP\AppFramework\Db\Entity;

class Note extends Entity implements \JsonSerializable {
    protected string $ownerUid = '';
    protected string $title = '';
    protected string $content = '';
    protected string $color = '#4f86f7';
    protected ?int $categoryId = null;
    protected string $type = 'note';
    protected string $priority = 'normal';
    protected ?string $assignedUid = null;
    protected ?int $dueAt = null;
    protected ?int $completedAt = null;
    protected int $createdAt = 0;
    protected int $updatedAt = 0;
    protected string $repeatRule = 'none';
    protected int $storageState = 0;
    protected int $revision = 1;

    /** Inicializuje ORM typy včetně integer revize; bez DB zápisu. */
    public function __construct() {
        $this->addType('id', 'integer');
        $this->addType('categoryId', 'integer');
        $this->addType('dueAt', 'integer');
        $this->addType('completedAt', 'integer');
        $this->addType('createdAt', 'integer');
        $this->addType('updatedAt', 'integer');
        $this->addType('storageState', 'integer');
        $this->addType('revision', 'integer');
    }

    // ------------------------------------------------------------------------
    /**
     * Sjednotí starší prázdný řetězec a databázovou hodnotu none pro API.
     * @return string Pravidlo nebo prázdný řetězec bez vedlejších účinků.
     */
    public function recurrenceRule(): string {
        return $this->repeatRule === 'none' ? '' : $this->repeatRule;
    }

    /** Vrací veřejný serializovaný stav poznámky včetně revize; bez vedlejších účinků. */
    public function jsonSerialize(): array {
        return [
            'id' => $this->getId(),
            'ownerUid' => $this->getOwnerUid(),
            'title' => $this->getTitle(),
            'content' => $this->getContent(),
            'color' => $this->getColor(),
            'categoryId' => $this->getCategoryId(),
            'type' => $this->getType(),
            'priority' => $this->getPriority(),
            'assignedUid' => $this->getAssignedUid(),
            'dueAt' => $this->getDueAt(),
            'completedAt' => $this->getCompletedAt(),
            'createdAt' => $this->getCreatedAt(),
            'updatedAt' => $this->getUpdatedAt(),
            'repeatRule' => $this->recurrenceRule(),
            'storageState' => $this->getStorageState(),
            'revision' => $this->getRevision(),
        ];
    }
}
