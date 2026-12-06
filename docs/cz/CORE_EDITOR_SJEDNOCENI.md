# Hacesoft Shared App Core – specifikace společného editoru podle Sticky Notes 2.0.19

> **Historický vývojový podklad:** funkcionalita editoru byla inventarizována na verzi 2.0.19. Ve vydané verzi 2.0.33 zůstává ukládání obsahu HTML; tento dokument není oznámením dokončené migrace na Markdown.

**Podklad:** zdroje `src/templates/shell.php`, `src/js/app.js`, `src/lib/Controller/EditorController.php`.
**Cíl:** rozšířit společný editor Core o ověřené možnosti původního HTML editoru. Tento dokument nepředstavuje již hotovou migraci.

## Přesný inventář současných ovládacích prvků

| Funkce | Současná implementace ve Sticky Notes | Požadavek na Core |
| --- | --- | --- |
| Přímá vizuální editace | Dvě pole `contenteditable` (`sn-rich-title` a `sn-rich-body`) | Editace WYSIWYG, nikoli jen textarea s náhledem |
| Undo / Redo | `execCommand('undo')`, `execCommand('redo')` | Stabilní historie a správné obnovení výběru |
| Odstavec | `formatBlock` → `p` | Ano |
| Nadpisy | `formatBlock` → `h1`, `h2`, `h3` | Ano |
| Citace | `formatBlock` → `blockquote` | Ano |
| Předformátovaný blok | `formatBlock` → `pre` | Ano |
| Tučné / kurzíva | `bold`, `italic` | Ano |
| Podtržení / přeškrtnutí | `underline`, `strikeThrough` | Ano, včetně zachování při importu |
| Zarovnání | `justifyLeft`, `justifyCenter`, `justifyRight` | Ano; bezpečné rozšíření Markdownu tam, kde nestačí |
| Odrážky a číslování | `insertUnorderedList`, `insertOrderedList` | Ano |
| Odkazy | `createLink` a `unlink` | Vložení, editace, odebrání a ověření protokolu URL |
| Tabulka | `insertHTML` vkládá pevnou tabulku 2 × 2 | Vložení a následná editace buněk/řádků/sloupců |
| Checklist | `insertHTML` vkládá znak `☐` do odstavce | Volitelně skutečný zaškrtávací seznam, bez ztráty starých znaků |
| Emoji | Vyhledávací a kategoriový picker, poslední použité; vložení `insertText` | Jeden sdílený picker, fungující i s klávesnicí/dotykem |
| Výběr a kurzor | Uložení/obnovení `Selection` při kliknutí na lištu | Zachovat pozici při změně formátování, emoji a odkazu |
| Synchronizace prostého textu | `syncPlainFields` pro databázová pole | Oddělené `getPlainText()` a `getStructuredContent()` |
| Formátovaný název | `titleHtml` oddělené od `bodyHtml` | Podporovat bohatý titulek jako volitelný režim |
| Vzhled papíru | Barevný podklad, linky/mřížka/tečky, kategorie, značka | Zůstanou v aplikaci, editor dodá pouze editační plochu |

## Současná důležitá omezení

- HTML editor stojí na zastarávajícím `document.execCommand` a netvoří strukturovaný model dokumentu.
- Vložení checklistu je jen znak `☐`, ne funkční interaktivní úkol.
- Tabulka se vloží jako jednoduchá 2 × 2; v editoru nejsou samostatná tlačítka pro přidávání/slučování buněk.
- Nejsou ověřeny speciální editace obrázků, příloh, vzorců, diagramů nebo syntax highlighting; nepovažovat je za existující funkce.
- HTML obsah je nyní uložen odděleně od prostého textu; nepřevádět pouze přepsáním pole.

## Požadavky na modernizovaný Core editor

1. Zvolit robustní strukturovaný model dokumentu a WYSIWYG renderer, **bez závislosti na execCommand**.
2. Podporovat otevření HTML, bezpečné čištění, práci s výběrem a kontrolovaný export do Markdownu nebo strukturovaného kanonického formátu.
3. Volitelný režim **WYSIWYG / Zdroj / Náhled**; nepřicházet o podtržení, zarovnání nebo složité tabulky při přepnutí.
4. Kompletní klávesové zkratky, přístupnost (role, názvy ovládacích prvků), mobilní dotyk a nepřerušovaná editace při změně velikosti.
5. API např. `create(host, options)`, `getValue()`, `setValue()`, `getPlainText()`, `focus()`, `destroy()`, `onChange()`; skutečné názvy sladit se stávajícím veřejným kontraktem Core.
6. Neimplementovat ukládání lístečků, sdílení ani jejich serverová oprávnění uvnitř Core editoru; to zůstává na Sticky Notes.
7. Bezpečnost: sanitace HTML, zákaz `javascript:` URL, obrana proti XSS, omezení paste/souborů, oddělení editoru od tajných údajů.

## Migrační pravidla (až další samostatná etapa)

- Vytvořit zálohu všech `titleHtml` a `bodyHtml` a odpovídajícího prostého textu; zachovat vlastníka, ID a checksum.
- Nejdřív ověřit konverzi HTML → nový formát → vizuální výsledek; nekompatibilní HTML nesmazat ani potichu nevykreslit bez formátování.
- Migrace musí být dávková, idempotentní, se stavem každé poznámky, ochranou souběžných úprav a možností bezpečného návratu.
- Převádět jeden vlastnický záznam, nikdy nevyrábět kopie pro každého uživatele, kterému je lísteček sdílen.
- Aktualizace a integrace About probíhají samostatně, bez této migrace.
