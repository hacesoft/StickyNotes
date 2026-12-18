<?php
/**
 * Úložiště formátování lístečků v konfiguraci vlastníka.
 * Legenda: $o objekt, $a pole, $s řetězec, $i celé číslo.
 * Historie: 2026-12-16 / 2.0.34 – sdílené ověřování a ukládání HTML při transakční revizi lístečku.
 * Zápisy jsou volány až po úspěšném atomickém porovnání revize v databázi.
 */

declare(strict_types=1);

namespace OCA\HcStickyNotes\Service;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\Note;
use OCP\IConfig;

final class NoteEditorStorage {
    private const MAX_EDITOR_BYTES = 262144;

    /** Vytvoří přístup k uživatelské konfiguraci; bez vedlejších účinků. */
    public function __construct(private IConfig $oConfig) {
    }

    /**
     * Ověří bezpečnost formátovaného obsahu a sestaví vyčištěná HTML pole.
     * @param array $aEditor Vstupní titleHtml a bodyHtml.
     * @return array Normalizovaná pole; neplatná data vyvolají výjimku.
     * @throws \InvalidArgumentException při nepovoleném vstupu.
     * Vedlejší účinky: žádné.
     */
    public function prepare(array $aEditor): array {
        if (!is_string($aEditor['titleHtml'] ?? null) || !is_string($aEditor['bodyHtml'] ?? null)
            || strlen($aEditor['titleHtml']) + strlen($aEditor['bodyHtml']) > self::MAX_EDITOR_BYTES) {
            throw new \InvalidArgumentException('Editor content is too large or invalid');
        }
        return [
            'titleHtml' => $this->sanitize($aEditor['titleHtml']),
            'bodyHtml' => $this->sanitize($aEditor['bodyHtml']),
        ];
    }

    /**
     * Uloží připravené HTML pod účet vlastníka poznámky.
     * @param Note $oNote Poznámka s ověřeným ID/vlastníkem.
     * @param array $aClean Výstup prepare().
     * @return void
     * Vedlejší účinek: zápis do uživatelské konfigurace Nextcloudu.
     */
    public function write(Note $oNote, array $aClean): void {
        $this->oConfig->setUserValue(
            $oNote->getOwnerUid(),
            Application::APP_ID,
            'note_editor_' . (int)$oNote->getId(),
            json_encode($aClean, JSON_THROW_ON_ERROR)
        );
    }

    /**
     * Přečte a bezpečně vyčistí HTML pro dostupnou poznámku.
     * @param string $sOwnerUid Účet vlastníka.
     * @param int $iNoteId Číselné ID poznámky.
     * @return array Dvojice titleHtml a bodyHtml.
     * Vedlejší účinky: pouze čtení konfigurace.
     */
    public function readForOwner(string $sOwnerUid, int $iNoteId): array {
        $sRaw = $this->oConfig->getUserValue($sOwnerUid, Application::APP_ID, 'note_editor_' . $iNoteId, '');
        $aData = json_decode($sRaw, true);
        if (!is_array($aData)) {
            return ['titleHtml' => '', 'bodyHtml' => ''];
        }
        return [
            'titleHtml' => $this->sanitize((string)($aData['titleHtml'] ?? '')),
            'bodyHtml' => $this->sanitize((string)($aData['bodyHtml'] ?? '')),
        ];
    }

    /**
     * Odstraní jen vlastněný historický formátovací záznam po skutečném smazání lístečku.
     * @param string $sOwnerUid Účet vlastníka.
     * @param int $iNoteId ID smazaného lístečku.
     * @return void
     * Vedlejší účinek: mazání jediné položky konfigurace.
     */
    public function delete(string $sOwnerUid, int $iNoteId): void {
        $this->oConfig->deleteUserValue($sOwnerUid, Application::APP_ID, 'note_editor_' . $iNoteId);
    }

    /**
     * Odstraní nebezpečné HTML prvky/URL bez vykonávání externího obsahu.
     * @param string $sHtml Dodané HTML k vyčištění.
     * @return string Bezpečné HTML.
     * Vedlejší účinky: pouze práce v paměti.
     */
    private function sanitize(string $sHtml): string {
        $oDocument = new \DOMDocument('1.0', 'UTF-8');
        // Povolujeme jen známé HTML prvky a bezpečná URL; regex zde nestačí.
        if (!@$oDocument->loadHTML('<?xml encoding="UTF-8"><body>' . $sHtml . '</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return htmlspecialchars($sHtml, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $oBody = $oDocument->getElementsByTagName('body')->item(0);
        $fnRender = static function (\DOMNode $oNode) use (&$fnRender): string {
            if ($oNode instanceof \DOMText) {
                return htmlspecialchars($oNode->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            if (!$oNode instanceof \DOMElement) {
                return '';
            }
            $sTag = strtolower($oNode->tagName);
            if (in_array($sTag, ['script', 'style', 'svg', 'math', 'iframe', 'object', 'form'], true)) return '';
            $sInside = '';
            foreach ($oNode->childNodes as $oChild) {
                $sInside .= $fnRender($oChild);
            }
            if (!in_array($sTag, ['p','br','strong','b','em','i','u','s','h1','h2','h3','h4','ul','ol','li','a','blockquote','code','pre','table','thead','tbody','tr','th','td'], true)) return $sInside;
            if ($sTag === 'br') return '<br>';
            if ($sTag === 'a') {
                $sHref = trim($oNode->getAttribute('href'));
                $sScheme = strtolower((string)parse_url($sHref, PHP_URL_SCHEME));
                if (!in_array($sScheme, ['http', 'https', 'mailto'], true)
                    || preg_match('/[\x00-\x20]/', $sHref)
                    || ($sScheme !== 'mailto' && !parse_url($sHref, PHP_URL_HOST))) {
                    return $sInside;
                }
                return '<a href="' . htmlspecialchars($sHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '" target="_blank" rel="noreferrer noopener">' . $sInside . '</a>';
            }
            return '<' . $sTag . '>' . $sInside . '</' . $sTag . '>';
        };
        $sClean = '';
        if ($oBody) {
            foreach ($oBody->childNodes as $oChild) {
                $sClean .= $fnRender($oChild);
            }
        }
        return trim($sClean);
    }
}
