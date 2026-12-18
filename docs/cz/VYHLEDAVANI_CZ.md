# Globální vyhledávání lístečků (od verze 2.0.35)

**Žluté lístečky** se zobrazují jako samostatný poskytovatel ve sjednoceném vyhledávání Nextcloudu 35. Stačí zadat alespoň dva znaky do hlavního vyhledávání Nextcloudu. Vyhledává se v titulku a v prostém textu poznámky; kliknutí otevře příslušný lísteček přímo v aplikaci.

## Oprávnění a soukromí

Vyhledávání probíhá pouze na serveru Nextcloudu, nikoli u externího poskytovatele. Každý dotaz používá identitu a aktuální skupiny uživatele předané Nextcloudem. Zobrazí pouze vlastní lístečky, přímo přiřazené lístečky, lístečky přiřazené aktuálním skupinám a poznámky sdílené s uživatelem nebo jeho skupinami. **Není možné vyhledat název či obsah soukromého lístečku jiného uživatele.** Otevření nalezeného výsledku navíc podléhá běžné kontrole přístupu aplikace.

Výsledky jsou stránkované (podle požadovaného limitu až 50 položek), od nejnověji upravených. Dlouhé dotazy jsou omezené a SQL LIKE znaky jsou ošetřené. Zobrazují se krátké textové náhledy bez HTML tagů. Neprobíhá indexace u externí služby ani ukládání zvláštní vyhledávací databáze.

## Omezení první etapy

Vyhledávání využívá běžné databázové LIKE nad titulkem a obsahem. Neobsahuje zatím fulltextové indexování velkých objemů dat, pokročilou morfologii ani zaručenou nezávislost na diakritice; výsledek závisí na kolaci databáze. Obsah formátovaného HTML editoru, který není obsažen v prostém textu lístečku, se zvlášť neindexuje. Kategorie a štítky zatím nejsou samostatnými zdroji hledání.

## Ověření po instalaci

1. V hlavním vyhledávacím poli Nextcloudu zadejte výraz ze svého lístečku.
2. Ověřte sekci **Žluté lístečky** a přímé otevření nalezeného výsledku.
3. Ve dvou uživatelských účtech ověřte, že se cizí soukromé poznámky nezobrazují, zatímco správně sdílené ano.
4. Zkontrolujte uživatelská a skupinová přiřazení a více než jednu stránku výsledků.

**Vývojová kontrola:** `php scripts/check-global-search.php` (izolovaný test s náhražkami rozhraní). Neprokazuje plný integrační běh v Nextcloudu, který musí být otestován zvlášť.
