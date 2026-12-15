# Infographics

Sinds 3.89.0. Eén publicatie voedt drie plekken: het archief, de eigen pagina van de infographic en de kaart in een artikel. Je vult alles één keer in, bij de publicatie. Een wijziging daar werkt overal door.

Het onderdeel staat per site aan of uit in SFP Beheer, Onderdelen, Infographics. Standaard staat het uit. De downloads per e-mail hebben een eigen onderdeel, dat ook standaard uit staat.

## Waar wat staat

| Plek | Adres | Wat de bezoeker ziet |
|---|---|---|
| Archief | `/infographics/` (FL: `/infograficos/`) | Alle gepubliceerde infographics in de taal van de site, als kaarten. Vult zichzelf. |
| Eigen pagina | `/infographics/<naam>/` | Het volledige beeld, met Delen, Pdf, tekstversie en de link naar het artikel. Dit is het vaste adres voor delen en bronvermelding. |
| In een artikel | blok Infographic | Een compacte kaart die de infographic boven het artikel opent. |
| Beeldadres | `/infographics/<naam>/beeld/` | Het adres in de insluitcode. Het stuurt door naar het actuele beeld. |

## Een infographic publiceren

1. Ga naar Infographics, Nieuwe toevoegen.
2. **Titel**: de titel op de kaart en in de bronvermelding (Merknaam • Titel). Mag een lang woord afbreken, typ dan een verticale streep op die plek: `functionerings|gesprek`.
3. **Inhoud**: de tekstversie van de infographic, in leesvolgorde. Tussenkoppen als kop (H2), een aangehaalde zin als blok Citaat met de spreker in het veld eronder.
4. **Uitgelichte afbeelding**: het kaartbeeld, een scène in de verhouding 3 op 2. Niet de lange infographic.
5. **Samenvatting**: de toelichting op de kaart, een korte situatie of vraag.
6. Vul het vak **Infographic** onder de editor in:

| Veld | Waar het verschijnt |
|---|---|
| Uitspraak in de tekstballon | Boven het kaartbeeld, en op de kaart in een artikel. Leeg: geen ballon. |
| Plek van de spreker in de illustratie | Procent vanaf links: waar het hoofd van de spreker staat (0 links, 50 midden, 100 rechts). De punt van de ballon wijst daar vanzelf naartoe, op elk scherm en bij elke uitspraak. |
| Tekst van de pijllink | Onder in de kaart. |
| Kop op de eigen pagina | De H1, een korte vraag. Leeg: de titel. |
| Introductie | Eén korte alinea onder de kop. |
| Volledige infographic | Het hele beeld. De alt-tekst zet je in de mediabibliotheek. |
| Onderschrift | Eén kort inzicht onder het beeld. |
| Verdiepend artikel en vraag | De kaart onder de tekstversie. |
| Taal | Alleen op SFP en SLB, voor een publicatie in de tweede taal. |

7. Zet onder **Downloadbestanden** de klikbare pdf en, als de tekst op één A4 te klein wordt, de printversie. Plaats ze hier en niet in de mediabibliotheek: daar krijgen ze een openbaar adres.
8. Bovenaan het vak staat wat er nog ontbreekt, en wat de bezoeker daardoor mist. Een onderdeel dat ontbreekt blijft gewoon weg; er komt geen lege knop.
9. Publiceer. De infographic staat meteen in het archief.

## Downloads: alleen per e-mail

Sinds het besluit van 14-12-2026 krijgt een bezoeker de downloadbestanden alleen na het invullen van zijn e-mailadres. Bekijken, vergroten, lezen, delen en insluiten blijven vrij.

- De knop **Pdf** opent een formulier met één veld. De bezoeker ontvangt één mail met tijdelijke links naar de klikbare pdf en de eventuele printversie. De links werken 24 uur.
- De bevestiging op de site bevat geen link. Is een link verlopen, dan komt de bezoeker terug op de pagina en kan hij opnieuw aanvragen.
- De aanvraag staat los van de nieuwsbrief en het CRM. De plugin bewaart het adres niet en schrijft niemand in.
- De bestanden staan in een eigen map buiten de mediabibliotheek en hebben geen openbaar adres.

Dit staat per site aan of uit met het onderdeel **Infographics: downloads per e-mail** (standaard uit). Uit: geen knop Pdf en geen mail. De teksten van het formulier en de mail staan in SFP Beheer, Teksten, groep Infographics.

### Testmodus en vrijgeven

Een infographic met downloadbestanden staat in de **testmodus** tot je de downloads bij die infographic vrijgeeft.

- Testmodus: de bestanden staan afgeschermd opgeslagen. Bezoekers zien geen knop Pdf en geen formulier, en de site weigert elke aanvraag.
- **Stuur mij een proefmail** (vak Infographic, onder Testmodus en vrijgeven): één mail naar het adres van je eigen account, met een link per opgeslagen bestand. De links werken 24 uur. Een ander adres opgeven kan niet. Je wordt nergens voor ingeschreven. Hooguit vijf proefmails per uur.
- De proefmail werkt alleen als het onderdeel op de site aanstaat en de infographic gepubliceerd is. Het onderdeel aanzetten verandert niets voor bezoekers zolang een infographic in de testmodus staat.
- **Vrijgeven**: vink **Downloads van deze infographic vrijgeven voor bezoekers** aan en sla op. Dat geldt alleen voor deze infographic. Het kan niet in dezelfde stap als het opslaan van een nieuw bestand: test eerst.
- Terug naar de testmodus: vink uit en sla op. Haal je alle bestanden weg, dan vervalt de vrijgave vanzelf.
- Leeg na het vrijgeven of terugzetten de caches van de pagina van de infographic.

## Een infographic in een artikel zetten

Voeg in het artikel het blok **Infographic** toe (groep Bouwstenen) en kies de publicatie. Het blok bewaart alleen de verwijzing. Je ziet de kaart meteen in de editor.

Haal je de publicatie offline (concept, prullenbak, wachtwoord), dan verdwijnt de kaart uit het artikel en uit het archief. In de editor zegt het blok dat de infographic niet meer gepubliceerd is.

## Een beeld of tekst vervangen

Open de publicatie en vervang het veld. Het archief, de eigen pagina en elke kaart in een artikel volgen direct.

Vervang je de volledige infographic, kies dan in het vak een nieuw bestand. Het adres van de pagina en het beeldadres in al uitgegeven insluitcodes blijven gelijk. Andere websites tonen het nieuwe beeld binnen ongeveer een uur. Leeg daarna de caches van de pagina.

Verander de naam in het adres (de slug) niet na publicatie: bronvermeldingen en insluitcodes op andere websites verwijzen ernaar.

## Teksten per site

De vaste teksten (de titel Infographics, de kernzin onder de titel, de vraag over hergebruik, de knoppen) staan in SFP Beheer, Teksten, groep Infographics. De kernzin is per merk anders: vul hem daar in.

## SEO

SureRank regelt titel, beschrijving, canonieke URL en deelvoorvertoning, zoals bij elk bericht. Gebruik ` • ` in de SEO-titel. Het deelbeeld is standaard de uitgelichte afbeelding; kies in SureRank een eigen deelbeeld van 1200 × 630 px.
