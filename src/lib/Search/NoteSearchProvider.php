<?php

declare(strict_types=1);

/**
 * Globální vyhledávání poznámek Nextcloudu 35.
 * Historie: 2026-12-16 / 2.0.35 – první poskytovatel s ACL, stránkováním a hlubokými odkazy.
 * Legenda: o=služba/objekt, s=řetězec, n=číslo, a=pole, b=boolean.
 */
namespace OCA\HcStickyNotes\Search;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\Note;
use OCA\HcStickyNotes\Db\NoteMapper;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Search\IProvider;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;
use OCP\Search\SearchResultEntry;

final class NoteSearchProvider implements IProvider {
    /**
     * Přijme pouze veřejné služby Nextcloudu a existující mapper poznámek.
     * @param NoteMapper $oNoteMapper Serverové načítání s kontrolou ACL.
     * @param IGroupManager $oGroupManager Aktuální členství uživatele ve skupinách.
     * @param IL10N $oL10n Překlady aplikace.
     * @param IURLGenerator $oUrls Bezpečná tvorba interních URL.
     * @return void Bez zápisu do dat.
     */
    public function __construct(
        private NoteMapper $oNoteMapper,
        private IGroupManager $oGroupManager,
        private IL10N $oL10n,
        private IURLGenerator $oUrls,
    ) {
    }

    /**
     * Vrátí celoserverově jedinečný identifikátor poskytovatele.
     * @return string App ID; bez vedlejších účinků.
     */
    public function getId(): string {
        return Application::APP_ID;
    }

    /**
     * Vrátí lokalizovaný název sekce výsledků.
     * @return string Uživatelský název; bez vedlejších účinků.
     */
    public function getName(): string {
        return $this->oL10n->t('Sticky Notes');
    }

    /**
     * Upřednostní vlastní aplikaci v globálním vyhledávání.
     * @param string $sRoute Aktuální Nextcloud route.
     * @param array $aRouteParameters Parametry route (nepoužívají se).
     * @return int Pořadí výsledků; bez vedlejších účinků.
     */
    public function getOrder(string $sRoute, array $aRouteParameters): int {
        return str_starts_with($sRoute, Application::APP_ID . '.') ? -1 : 50;
    }

    /**
     * Vyhledá pouze poznámky, na které má konkrétní uživatel přístup.
     * @param IUser $oUser Uživatel předaný systémem vyhledávání.
     * @param ISearchQuery $oQuery Výraz, limit a kurzor z Nextcloudu.
     * @return SearchResult Stránkované výsledky s odkazy přímo do editoru.
     * Vedlejší účinky: pouze SELECT, žádný externí přenos ani změna dat.
     */
    public function search(IUser $oUser, ISearchQuery $oQuery): SearchResult {
        $sTerm = trim($oQuery->getTerm());
        $nLimit = max(1, min(50, (int) $oQuery->getLimit()));
        $sCursor = (string) ($oQuery->getCursor() ?? '');
        $nOffset = ($sCursor !== '' && ctype_digit($sCursor)) ? min(100000, (int) $sCursor) : 0;

        // Nevracet žádná data při prázdném, příliš krátkém nebo neúměrně dlouhém dotazu.
        if (mb_strlen($sTerm) < 2 || mb_strlen($sTerm) > 160) {
            return SearchResult::complete($this->getName(), []);
        }

        $aGroupIds = $this->oGroupManager->getUserGroupIds($oUser);
        $aNotes = $this->oNoteMapper->searchForUser(
            $oUser->getUID(),
            $aGroupIds,
            $sTerm,
            $nLimit + 1,
            $nOffset,
        );
        $bHasMore = count($aNotes) > $nLimit;
        $aEntries = [];
        $sIconUrl = $this->oUrls->linkTo(Application::APP_ID, 'img/app.svg');
        $sBaseUrl = $this->oUrls->linkToRoute(Application::APP_ID . '.page.index');

        foreach (array_slice($aNotes, 0, $nLimit) as $oNote) {
            /** @var Note $oNote */
            $sTitle = trim($oNote->getTitle());
            $sContent = html_entity_decode(strip_tags($oNote->getContent()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $sContent = trim((string) preg_replace('/\s+/u', ' ', $sContent));
            $sExcerpt = mb_substr($sContent, 0, 130);
            if (mb_strlen($sContent) > 130) {
                $sExcerpt .= '…';
            }

            $aEntries[] = new SearchResultEntry(
                $sIconUrl,
                $sTitle !== '' ? $sTitle : $this->oL10n->t('Untitled note'),
                $sExcerpt,
                $sBaseUrl . '?note=' . rawurlencode((string) $oNote->getId()),
            );
        }

        // V Nextcloudu 35 vyžaduje paginated() neprázdný kurzor (int|string).
        // Poslední stránka proto použije complete(), nikoli cursor=null v paginated().
        if (!$bHasMore) {
            return SearchResult::complete($this->getName(), $aEntries);
        }
        return SearchResult::paginated(
            $this->getName(),
            $aEntries,
            (string) ($nOffset + count($aEntries)),
        );
    }
}
