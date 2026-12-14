# Tools: soorten, de toolpagina, het blok Tool, meting

Een tool is een bericht van het type **Online tools** met een korte beschrijving (JSON, metaveld `sfp_tool`) als inhoud. Per soort draait één vaste motor in de browser van de bezoeker; de site bewaart geen antwoorden. Alle 49 oude tools op de NL-sites zijn naar deze motor omgezet; SwS heeft één tool (FAST presentation builder, 1076).

## Soorten

| Soort | Wat de bezoeker doet | Resultaat |
|---|---|---|
| Zelftest (test) | Stellingen beantwoorden, voortgang, profiel | Uitslag met passend artikel; optioneel formulier na de uitslag |
| Generator | Keuzes en korte invulvelden, één handeling per scherm | Tekst om te kopiëren, pdf, Word |
| Rekenaar | Velden, geen knop | Uitkomst terwijl je typt |
| Checklist | Punten afvinken | Telt wat is afgevinkt |
| Tekstanalyse | Tekst plakken | Beoordeling; slimme laag (AI) komt later |

Waar de soort staat: in de toolbeschrijving als `"soort"` (test, generator, rekenaar, checklist, tekstanalyse) en in Deze pagina onder Tool, Soort (Generator, Rekenaar, Checklist). Het paneel toont alleen de drie die hetzelfde motorformat delen en daar alleen het label boven de titel wisselen; test en tekstanalyse hebben een eigen motor en volgen uit de beschrijving. Voorbeelden: checklist DPS "Presentatie checklist" (punten met vinkjes, telt wat is afgevinkt); tekstanalyse DST "B1-checker" (tekst plakken, taalniveau). Een test (zelftest-soort) heeft stellingen, een rekenregel en profielen; voorbeeld CVD "Kolb leerstijlentest".

Netwerkprincipe (besluit 30-10): elk scherm van een tool vraagt één handeling. Een keuze gaat vanzelf door; alleen bij typen een knop Verder. Een keuze in de kaartweergave kan een hulptegel krijgen (sinds 3.27.0): `"hulp"` op het veld (de tekst op de tegel, bijvoorbeeld "What is the difference?") plus een `"uitleg"` per optie; de extra tegel opent onder de tegels een paneel met per optie de uitleg en telt niet als antwoord. Voorbeeld SwS 1076, eerste stap. Sinds 3.55.0 (besluiten Stephan 13-11-2026), alleen in de kaartweergave: een kaart met letters opent na de eerste keuze over het hele scherm, met een balk met de toolnaam en Sluiten; Sluiten of Escape zet de kaart terug op de pagina met de antwoorden en de focus (uit te zetten met `"weergave": { "volledig": false }`). Een tekstveld (kort of tekstvak) kan keuzetegels krijgen: `"suggesties"` is een lijst teksten of items `{ "tekst", "als" }`; een tegel vult het veld, dat daarna aan te passen is, en een tegel "Iets anders" zet de cursor in het veld. `"zin": true` toont boven de vraag de resultaatkop tot nu toe, met het nog open deel (tussen [ ] via `anders`) gemarkeerd; een eigen sjabloon mag ook. Een keuze kan structuuradvies krijgen: `"aanbevolen_als"` per optie (een voorwaarde, bijvoorbeeld `{ "veld": "verb", "in": ["Inform"] }`) en `"aanbevolen_label"` op het veld (met plaatshouders, bijvoorbeeld "Advised for {verb|bank:praat}"); de aanbevolen tegel staat vooraan met een label. In de resultaatkop krijgt eigen tekst een kleine eerste letter en geen leesteken aan het eind (behalve een afkorting of het Engelse I); elders kan dat met het filter `deelzin`. Voortgang als de letters van het model bovenaan (F A S T), afgeronde letters klikbaar. Uitslag: kop is het antwoord in één zin, daaronder dichte uitklapblokken; acties Download PDF, Copy, Word, Share link, Start again, duimpjes.

## Variant printkaarten (sinds 3.87.0)

Een generator kan de variant **printkaarten** hebben: de bezoeker vult kaartjes in (titel, steekwoorden, regie), ziet het voorbeeld en downloadt een pdf met vier kaarten van A7 per A4, met snijtekens en een controlelijn van 50 mm. Voorbeeld: DPS "Presentatiekaartjes printen op A7". In de beschrijving staat `"soort": "generator"` met `"variant": "printkaarten"`; Controleren toont de variant en het aantal voorbeeldkaarten. De invoer van de bezoeker blijft in zijn browser; mail, deellink, kopieer, Word, duimpjes en een formulier bestaan bij deze variant niet. De redacteur zet de uitleg over het printen als blokken onder de tool (Stappen, Uitklap), zodat die ook zonder JavaScript te lezen is. De technische beschrijving staat in `assets/tool/LEESMIJ.md`.

### Indeling van de kaartmaker (sinds 3.88.0)

- Eén beslissing, in `indeling()` in `printkaarten.js`: breed vanaf 881 px beschikbare breedte van het artikel (staat de tool in een artikel: van de tool zelf), anders smal. Het script zet `sfp-pk--breed` of `sfp-pk--smal` en verplaatst het ene voorbeeld; in de opmaak beslist geen breedteregel mee.
- Breed: invoer links, voorbeeld rechts en vastgezet onder de sitekop. Smal: kaartnummers, kaart, tabjes met één veld, uitklap Volgorde en verwijderen, download.
- Typen (`sfp-pk--typen`): alleen op een aanraakscherm met een veld actief en weinig hoogte. Bij minder dan 435 px hoogte toont het voorbeeld de uitsnede van het actieve veld (`sfp-pk--uitsnede`).
- Past de tekst niet, dan toont het smalle scherm de laatste passende versie. Die staat alleen in het geheugen van het tabblad.


## De toolpagina

**Boven de titel:** de soort als regel (Generator; met pijler: Self-test in Presence). **Onder de titel:** één alinea (wat de tool doet, hoe lang het duurt, wat je krijgt; gemeten 1076: "Answer a few short questions and get a plan for your talk: ..."). **Dan de tool** (komt vanzelf). **Daarna de pagina-inhoud** die de redacteur schrijft: Stappen (de methode in stappen), een Uitklap compact "How your plan is built" met de regels achter de uitkomst als tekst, FAQ. **Onderaan:** makerskaart Made by (foto, naam, rol, bio, Updated, Fact-checked, Based on), voet, geen promokaart.

De plugin zet een noscript-tekst: "This tool needs JavaScript. The statements and the calculation rule are below." Daarom moet de werking als tekst op de pagina staan (LLMO-norm): de stellingen en puntentelling van een test, de regels of formule van een generator of rekenaar.

## Wat de redacteur doet

1. Tekst van de pagina schrijven: alinea onder de titel, Stappen, How it works, FAQ; in de taal en stijl van de site.
2. In Deze pagina: pijler kiezen (anders alleen de soort in de regel boven de titel), uitgelichte afbeelding instellen.
3. SureRank: titel, omschrijving, focus keyword; OG-beeld.
4. Teksten in de tool (vragen, opties, uitslagteksten) aanleveren als lijst; Claude zet ze in de beschrijving via REST. De beschrijving staat onder Geavanceerd in Deze pagina en is als JSON te lezen; Controleren telt soort, stappen, velden, resultaatonderdelen en acties.
5. Sjabloonwoorden tussen rechte haken ([Verb], [your audience]) vervangen of laten staan als ze bewust een invulplek zijn; SFP Beheer meldt ze als "sjabloontekst niet ingevuld".

**Meldingen bij een tool en wat je ermee doet**

| Melding (SFP Beheer, Overzicht of Controleren) | Herstellen of bewust laten staan |
|---|---|
| Sjabloontekst niet ingevuld | Herstellen, tenzij de haken een invulplek in de uitslag zijn (zoals "[Verb] [your audience], so that [what changes]" op 1076): dan bewust laten staan |
| Geen uitgelichte afbeelding | Herstellen: nodig voor overzichten en delen |
| Geen pijler | Herstellen zodra de pijler bestaat; tot dan toont de regel alleen de soort |
| Geen formulier na de uitslag | Bewuste keuze per tool (besluit Stephan); laten staan als er geen formulier hoort |
| Fouten in de beschrijving (Controleren) | Altijd herstellen; de tool rendert anders niet |

## Wat de redacteur niet doet

- De JSON zelf bewerken zonder afspraak; een fout breekt de tool.
- De tool nabouwen met blokken of HTML.
- Een promokaart of Zelftest-oproep op een toolpagina zetten.
- De slug wijzigen van een tool die vanuit een pdf of artikel wordt gelinkt.

## Het blok Tool op een andere pagina

**Tool** (`sfp/tool`): kies de tool; weergave Hele tool of Compact. Compact in de held van een pagina maakt een tool-held (SwS /last-minute-presentation/, tool 1076 in de tweede kolom van de Held). Op de pagina van de tool zelf plaats je het blok niet.

## Een tool die bij één artikel hoort (alleen in artikel)

Sinds 3.28.0. Een test die bij één artikel hoort (de korte tests in de DGA-artikelen), hoort niet op /tools/. Zet in Deze pagina van de tool het vinkje **Alleen in artikel** aan (metaveld `sfp_tool_alleen_artikel`, ook via REST te zetten). De tool blijft gepubliceerd, zodat het blok Tool hem in het artikel toont en de deellink, de duimpjes en de mail werken. Verder:

- niet in het tooloverzicht /tools/ en niet in een berichtenraster van tools;
- niet in de kaarten Andere tools onder een andere tool;
- niet in de sitemap (SureRank en de sitemap van WordPress);
- het eigen adres stuurt door (301) naar het artikel dat hem met het blok Tool of de code `[sfp_tool]` plaatst, met de vraagtekens van een deellink erbij; is er geen artikel, dan geeft het adres 404 en noindex.

In de keuzelijst van het blok Tool staat zo'n tool met "(alleen in artikel)" erachter; SFP Beheer, Online tools, toont hetzelfde label. Het beheer (wp-admin, REST, WP-CLI) ziet altijd alle tools.

## Voorbeeldlink van een concept

Sinds 3.28.0 rendert een tool in concept ook op zijn voorbeeldlink (knop Voorbeeldlink in Deze pagina), voor wie niet is ingelogd. De routes van de tool (mail naar jezelf, duimpjes) werken pas na publicatie.

## Meting

Elke tool stuurt het event `sfp_tool` naar de dataLayer met actie (start, stap, afgerond, kopieren, download_pdf, download_word, slides_prompt, opnieuw, hulp), tool_id, tool_slug, stap_nummer, stap_totaal en weergave. Nooit antwoorden of ingevulde tekst. GTM per site stuurt het naar GA4; "afgerond" is geen sleutelgebeurtenis. Tekstfeedback bij een duimpje gaat naar het adres in SFP Beheer, Online tools.

## Formulier na de uitslag

Een test kan een SureForms-formulier na de uitslag krijgen (acties.formulier). Of een test een formulier krijgt, besluit Stephan per test (registerklus tools-pijler-en-formulier: "besluiten per test bij Stephan", na afstemming met Nina). Nina toetst de inhoud van de test; het formulierbesluit is van Stephan. De pluginkant (verborgen velden met tool-slug en uitslagtitel) staat gepland.
