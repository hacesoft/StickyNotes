# Ochrana proti souběžným úpravám lístečků (od 2.0.34)

Při otevření lístečku si aplikace zapamatuje jeho číselnou `revision`.
Při ukládání odešle serveru původní revizi spolu s textem a HTML formátováním.
Server používá atomický zápis s podmínkou `WHERE revision = <původní hodnota>` a revizi při úspěchu zvýší o 1.
Pokud už lísteček jiný uživatel změnil, API vrátí HTTP **409** s kódem `NOTE_CONFLICT`.

**Chování při konfliktu:** editor zůstane otevřený, rozepsané změny se neztratí a objeví se lokalizované upozornění. Před opětovným načtením si je uživatel může zkopírovat. Automatické sloučení různých verzí není zatím implementováno.
Stejnou revizi požaduje API při dokončení úkolu i smazání lístečku. Sdílení nadále podléhá původnímu serverovému ověření práv.

## Aktualizace a migrace

Nová nativní migrace `Version2000Date20261216000000.php` pouze přidá `revision` do tabulky `hc_stickynotes_notes`, se základní hodnotou **1** pro všechny existující záznamy. Původní migrace zůstává beze změny. Tato změna nemaže žádná data ani nevytváří náhradní tabulky. Zálohujte databázi před aktualizací.

## Testovací scénáře

1. Otevřete tentýž sdílený lísteček pod dvěma účty.
2. Účet A uloží editaci; jeho revize se zvýší.
3. Účet B se pokusí uložit starou editaci: musí dostat HTTP 409; náhled na novější záznam se nesmí přepsat a rozepsaný text B musí zůstat otevřený.
4. Zopakujte test pro dokončení úkolu a odstranění lístečku.
5. Ověřte zachování HTML, kategorií, přiřazení a oznámení po úspěšném zápisu.
6. Ověřte migraci existující produkční zálohy i čistou instalaci na podporované databázi a v izolovaném Nextcloudu.

**Omezení:** tuto verzi nepovažujte za plně provozně ověřenou, dokud neprojde Publisher CP21 a integračním testem na Nextcloudu 35. Současné formátování je uloženo v konfiguraci vlastníka; nová hlavní operace ukládá text i formátování společně. Návrh sjednoceného Core editoru a automatické třícestné sloučení změn je samostatný budoucí úkol.
