<?php
/**
 * SFP Page Config - Vaste teksten voor bezoekers, per taal
 *
 * Teksten die de plugin zelf op de site zet (de knop onderaan, "Groep 1",
 * "Inhoudsopgave", de labels bij reviews) stonden tot en met 2.12.0 vast in
 * het Nederlands in de code, ook op de Engelse en de Braziliaanse site.
 *
 * Vanaf 3.0.0 heeft elke tekst een standaard in het Nederlands, Engels en
 * Braziliaans-Portugees. De taal volgt de sitetaal van WordPress. Een site kan
 * een tekst overschrijven op het scherm Teksten; leeg betekent de standaard.
 *
 * De Engelse en Portugese standaardteksten zijn een concept tot Stephan ze
 * heeft bevestigd. De labels van de artikelopmaak staan in
 * includes/artikel-teksten.php; een deel daarvan is hier ook aan te passen.
 *
 * @package SFP_Page_Config
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Taal van de site voor de vaste teksten: nl, en of pt.
 *
 * @return string
 */
function sfp_page_config_taal() {
    $locale = strtolower( (string) get_locale() );
    if ( 0 === strpos( $locale, 'nl' ) ) {
        return 'nl';
    }
    if ( 0 === strpos( $locale, 'pt' ) ) {
        return 'pt';
    }
    return 'en';
}

/**
 * Alle teksten die op het scherm Teksten staan.
 *
 * Per sleutel: de groep en het label in het beheer, de standaard per taal, of
 * het een lange tekst is, en waar de eigen tekst van de site staat ('opslag'
 * is een pad in sfp_settings; zonder 'opslag' is dat teksten.<sleutel>).
 * 'artikel' verwijst naar een sleutel in includes/artikel-teksten.php.
 *
 * @return array<string, array>
 */
function sfp_page_config_teksten_register() {
    static $register = null;
    if ( null !== $register ) {
        return $register;
    }

    $register = array(
        'home_adviesgesprek'          => array(
            'groep' => 'Homepage',
            'label' => 'Openingsknop naar de gesprekstab',
            'nl'    => 'Plan een adviesgesprek',
            'en'    => 'Book a consultation',
            'pt'    => 'Agende uma conversa',
        ),
        'home_teller_van'             => array(
            'groep' => 'Homepage',
            'label' => 'Plaats in de rij beoordelingen',
            'nl'    => 'van',
            'en'    => 'of',
            'pt'    => 'de',
        ),
        'home_footer_kennis'          => array(
            'groep' => 'Homepage',
            'label' => 'Voetmenu kennis',
            'nl'    => 'Kennis',
            'en'    => 'Explore',
            'pt'    => 'Conhecimento',
        ),
        'home_footer_organisatie'     => array(
            'groep' => 'Homepage',
            'label' => 'Voetmenu organisatie',
            'nl'    => 'Organisatie',
            'en'    => 'SpeakwithSteve',
            'pt'    => 'Institucional',
        ),
        'logostrook_vorige'           => array(
            'groep' => 'Homepage',
            'label' => 'Vorige logo’s',
            'nl'    => 'Vorige logo’s',
            'en'    => 'Previous logos',
            'pt'    => 'Logotipos anteriores',
        ),
        'logostrook_volgende'         => array(
            'groep' => 'Homepage',
            'label' => 'Volgende logo’s',
            'nl'    => 'Volgende logo’s',
            'en'    => 'Next logos',
            'pt'    => 'Próximos logotipos',
        ),
        'sws_menu_coaching'           => array(
            'groep' => 'SwS',
            'label' => 'Menulink coaching',
            'nl'    => 'Coaching',
            'en'    => 'Coaching',
            'pt'    => 'Coaching',
        ),
        'sws_menu_boek'               => array(
            'groep' => 'SwS',
            'label' => 'Menulink boek',
            'nl'    => 'Het boek',
            'en'    => 'The book',
            'pt'    => 'O livro',
        ),
        'sws_menu_over'               => array(
            'groep' => 'SwS',
            'label' => 'Menulink biografie',
            'nl'    => 'Over Stephan',
            'en'    => 'About Stephan',
            'pt'    => 'Sobre Stephan',
        ),
        'sws_menu_faq'                => array(
            'groep' => 'SwS',
            'label' => 'Menulink vragen',
            'nl'    => 'Veelgestelde vragen',
            'en'    => 'FAQ',
            'pt'    => 'Perguntas frequentes',
        ),
        'sws_telefoon'                => array(
            'groep' => 'SwS',
            'label' => 'Telefoonveld contactformulier',
            'nl'    => 'Telefoonnummer (optioneel)',
            'en'    => 'Phone number (optional)',
            'pt'    => 'Telefone (opcional)',
        ),
        'sws_verzend'                 => array(
            'groep' => 'SwS',
            'label' => 'Verzendknop contactformulier',
            'nl'    => 'Bericht versturen',
            'en'    => 'Send message',
            'pt'    => 'Enviar mensagem',
        ),
        // Knop onderaan.
        'knop_coaching'               => array(
            'groep'  => 'Knop onderaan',
            'label'  => 'Coaching',
            // Sinds 3.31.0 (besluit Stephan 7-11, NL-vorm coachpagina).
            'nl'     => 'Plan je proefsessie',
            'en'     => 'Book a discovery call',
            'pt'     => 'Agende uma conversa',
            'opslag' => 'sticky_cta.coaching.text',
        ),
        'knop_training'               => array(
            'groep'  => 'Knop onderaan',
            'label'  => 'Training',
            'nl'     => 'Plan een kennismaking in',
            'en'     => 'Reserve your place',
            'pt'     => 'Reserve sua vaga',
            'opslag' => 'sticky_cta.training.text',
        ),
        'knop_wachtlijst'             => array(
            'groep' => 'Knop onderaan',
            'label' => 'Training zonder geplande groep (wachtlijststand)',
            'nl'    => 'Plan je oriëntatiegesprek',
            'en'    => 'Book your intro call',
            'pt'    => 'Agende sua conversa de orientação',
        ),
        'knop_home'                   => array(
            'groep'  => 'Knop onderaan',
            'label'  => 'Home',
            // Sinds 3.34.0. Per pagina te kiezen (bijvoorbeeld de zelftest).
            'nl'     => 'Plan een kennismaking',
            'en'     => 'Book an introduction',
            'pt'     => 'Agende uma conversa',
            'opslag' => 'sticky_cta.home.text',
        ),
        'knop_over'                   => array(
            'groep'  => 'Knop onderaan',
            'label'  => 'Over',
            // Sinds 3.37.0: de Over-pagina (naar het slot #kennismaken).
            'nl'     => 'Plan een kennismaking',
            'en'     => 'Book an introduction',
            'pt'     => 'Agende uma conversa',
            'opslag' => 'sticky_cta.over.text',
        ),
        'knop_incompany'              => array(
            'groep'  => 'Knop onderaan',
            'label'  => 'Incompany',
            // Netwerknorm sinds 3.0.0 (besluit 11-10-2026): gelijk aan wat de
            // sites al toonden.
            'nl'     => 'Plan je adviesgesprek',
            'en'     => 'Request a proposal',
            'pt'     => 'Peça uma proposta',
            'opslag' => 'sticky_cta.incompany.text',
        ),

        // Artikelen: een keuze uit de labels van de artikelopmaak.
        // Begrip (3.22.0): het label van het blok "In een presentatie"
        // past niet op elke site (DST, CVD); per site aan te passen.
        'artikel_in_een_talk'         => array(
            'groep'   => 'Artikelen',
            'label'   => 'Label van het blok "In een presentatie" bij een begrip',
            'artikel' => 'in_een_talk',
        ),
        'artikel_samenvatting'        => array(
            'groep'   => 'Artikelen',
            'label'   => 'Samenvatting',
            'artikel' => 'samenvatting',
        ),
        'artikel_inhoud'              => array(
            'groep'   => 'Artikelen',
            'label'   => 'Inhoudsopgave',
            'artikel' => 'inhoud',
        ),
        'artikel_naar_boven'          => array(
            'groep'   => 'Artikelen',
            'label'   => 'Naar boven',
            'artikel' => 'naar_boven',
        ),
        'artikel_gecheckt'            => array(
            'groep'   => 'Artikelen',
            'label'   => 'Gecontroleerd',
            'artikel' => 'gecheckt',
        ),
        'artikel_redactiebeleid'      => array(
            'groep'   => 'Artikelen',
            'label'   => 'Link naar de redactionele verantwoording',
            'artikel' => 'redactiebeleid',
        ),
        'affiliate_regel'             => array(
            'groep'  => 'Artikelen',
            'label'  => 'Affiliatelinks, korte regel',
            'nl'     => 'Bevat affiliate links',
            'en'     => '',
            'pt'     => '',
            'opslag' => 'affiliate_regel',
        ),
        'affiliate_uitleg'            => array(
            'groep'  => 'Artikelen',
            'label'  => 'Affiliatelinks, uitleg onder het artikel',
            'nl'     => 'In dit artikel verwijzen we soms naar boeken en hulpmiddelen via een affiliate link. Koop je via zo\'n link iets, dan ontvangen wij een kleine commissie. Jij betaalt niets extra. Zo kunnen we de kwaliteit van ons expertisecentrum waarborgen.',
            'en'     => '',
            'pt'     => '',
            'lang'   => true,
            'opslag' => 'affiliate_uitleg',
        ),

        // Leestijd en inhoudsopgave op pagina's zonder artikelopmaak.
        'leestijd_label'              => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Leestijd',
            'nl'    => 'LEESTIJD',
            'en'    => 'READING TIME',
            'pt'    => 'TEMPO DE LEITURA',
        ),
        'minuut'                      => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Eén minuut',
            'nl'    => 'minuut',
            'en'    => 'minute',
            'pt'    => 'minuto',
        ),
        'minuten'                     => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Meer minuten',
            'nl'    => 'minuten',
            'en'    => 'minutes',
            'pt'    => 'minutos',
        ),
        'inhoudsopgave'               => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Inhoudsopgave',
            'nl'    => 'Inhoudsopgave',
            'en'    => 'Contents',
            'pt'    => 'Conteúdo',
        ),
        'naar_boven'                  => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Naar boven',
            'nl'    => 'Naar boven',
            'en'    => 'Back to top',
            'pt'    => 'Voltar ao topo',
        ),
        'vorig_hoofdstuk'             => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Vorig hoofdstuk',
            'nl'    => 'Vorig hoofdstuk',
            'en'    => 'Previous chapter',
            'pt'    => 'Capítulo anterior',
        ),
        'volgend_hoofdstuk'           => array(
            'groep' => 'Leestijd en inhoudsopgave',
            'label' => 'Volgend hoofdstuk',
            'nl'    => 'Volgend hoofdstuk',
            'en'    => 'Next chapter',
            'pt'    => 'Próximo capítulo',
        ),

        // Reviews.
        'reviews_basis_een'           => array(
            'groep' => 'Reviews',
            'label' => 'Samenvatting bij één review',
            'nl'    => 'Op basis van %s review',
            'en'    => 'Based on %s review',
            'pt'    => 'Com base em %s avaliação',
        ),
        'reviews_basis'               => array(
            'groep' => 'Reviews',
            'label' => 'Samenvatting',
            'nl'    => 'Op basis van %s reviews',
            'en'    => 'Based on %s reviews',
            'pt'    => 'Com base em %s avaliações',
        ),
        'reviews_uitstekend'          => array(
            'groep' => 'Reviews',
            'label' => 'Oordeel vanaf 4,5',
            'nl'    => 'Uitstekend',
            'en'    => 'Excellent',
            'pt'    => 'Excelente',
        ),
        'reviews_zeer_goed'           => array(
            'groep' => 'Reviews',
            'label' => 'Oordeel vanaf 4,0',
            'nl'    => 'Zeer goed',
            'en'    => 'Very good',
            'pt'    => 'Muito bom',
        ),
        'reviews_goed'                => array(
            'groep' => 'Reviews',
            'label' => 'Oordeel vanaf 3,5',
            'nl'    => 'Goed',
            'en'    => 'Good',
            'pt'    => 'Bom',
        ),
        'reviews_gemiddeld'           => array(
            'groep' => 'Reviews',
            'label' => 'Oordeel vanaf 3,0',
            'nl'    => 'Gemiddeld',
            'en'    => 'Average',
            'pt'    => 'Regular',
        ),
        'reviews_matig'               => array(
            'groep' => 'Reviews',
            'label' => 'Oordeel onder 3,0',
            'nl'    => 'Matig',
            'en'    => 'Fair',
            'pt'    => 'Fraco',
        ),
        'reviews_lees_verder'         => array(
            'groep' => 'Reviews',
            'label' => 'Lange review openen',
            'nl'    => 'Lees verder',
            'en'    => 'Read more',
            'pt'    => 'Leia mais',
        ),
        'reviews_zonder_naam'         => array(
            'groep' => 'Reviews',
            'label' => 'Namen zonder echte naam (komma tussen de namen; zo\'n review komt niet als kaart in beeld)',
            'nl'    => 'Cursist, Deelnemer, Anoniem, Anonieme cursist',
            'en'    => 'Participant, Anonymous, Student, Delegate',
            'pt'    => 'Aluno, Aluna, Participante, Anônimo',
        ),

        'reviews_volledig'            => array(
            'groep' => 'Reviews',
            'label' => 'Volledige review openen',
            'nl'    => 'Lees de hele review',
            'en'    => 'Read full review',
            'pt'    => 'Ler avaliação completa',
        ),
        'reviews_minder'              => array(
            'groep' => 'Reviews',
            'label' => 'Lange review sluiten',
            'nl'    => 'Minder tonen',
            'en'    => 'Show less',
            'pt'    => 'Mostrar menos',
        ),
        'reviews_geleden'             => array(
            'groep' => 'Reviews',
            'label' => 'Ouderdom van een eigen review',
            'nl'    => '%s geleden',
            'en'    => '%s ago',
            'pt'    => 'há %s',
        ),
        'reviews_vorige'              => array(
            'groep' => 'Reviews',
            'label' => 'Knop vorige, voor schermlezers',
            'nl'    => 'Vorige review',
            'en'    => 'Previous review',
            'pt'    => 'Avaliação anterior',
        ),
        'reviews_volgende'            => array(
            'groep' => 'Reviews',
            'label' => 'Knop volgende, voor schermlezers',
            'nl'    => 'Volgende review',
            'en'    => 'Next review',
            'pt'    => 'Próxima avaliação',
        ),
        'reviews_sterren'             => array(
            'groep' => 'Reviews',
            'label' => 'Sterren, voor schermlezers',
            'nl'    => '%d van de 5 sterren',
            'en'    => '%d out of 5 stars',
            'pt'    => '%d de 5 estrelas',
        ),

        // Logostrook (sinds 3.14.0).
        'logostrook_label'            => array(
            'groep' => 'Logostrook',
            'label' => 'Label boven de logo\'s, als het blok geen eigen label heeft',
            'nl'    => 'Vertrouwd door teams van',
            'en'    => 'Trusted by teams at',
            'pt'    => 'Com a confiança de equipes de',
        ),

        // Kopieerblok (sinds 3.20.0).
        'kopieer_knop'                => array(
            'groep' => 'Kopieerblok',
            'label' => 'Knop',
            'nl'    => 'Kopieer',
            'en'    => 'Copy',
            'pt'    => 'Copiar',
        ),
        'kopieer_klaar'               => array(
            'groep' => 'Kopieerblok',
            'label' => 'Na het kopiëren',
            'nl'    => 'Gekopieerd',
            'en'    => 'Copied',
            'pt'    => 'Copiado',
        ),
        'kopieer_mislukt'             => array(
            'groep' => 'Kopieerblok',
            'label' => 'Als kopiëren niet lukt',
            'nl'    => 'De tekst is geselecteerd. Druk op Ctrl+C (Mac: Cmd+C) om te kopiëren.',
            'en'    => 'The text is selected. Press Ctrl+C (Mac: Cmd+C) to copy.',
            'pt'    => 'O texto está selecionado. Pressione Ctrl+C (Mac: Cmd+C) para copiar.',
        ),
        'kopieer_meer'                => array(
            'groep' => 'Kopieerblok',
            'label' => 'Lange tekst openen',
            'nl'    => 'Toon alles',
            'en'    => 'Show all',
            'pt'    => 'Mostrar tudo',
        ),
        'kopieer_minder'              => array(
            'groep' => 'Kopieerblok',
            'label' => 'Lange tekst inklappen',
            'nl'    => 'Toon minder',
            'en'    => 'Show less',
            'pt'    => 'Mostrar menos',
        ),

        // Bronnenlijst (sinds 3.20.0; teksten gelijk aan het snippet v1.11).
        'bronnen_intro_een'           => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Inleiding bij één bron (%1$s is de site, %2$s het aantal)',
            'nl'    => 'De content van %1$s is gebaseerd op <strong>%2$s</strong> bron. Deze pagina toont die bron en de artikelen waarin hij voorkomt.',
            'en'    => 'The content of %1$s is based on <strong>%2$s</strong> source. This page shows that source and the articles that cite it.',
            'pt'    => 'O conteúdo de %1$s se baseia em <strong>%2$s</strong> fonte. Esta página mostra essa fonte e os artigos em que ela aparece.',
            'lang'  => true,
        ),
        'bronnen_intro_meer'          => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Inleiding bij meer bronnen (%1$s is de site, %2$s het aantal)',
            'nl'    => 'De content van %1$s is gebaseerd op <strong>%2$s</strong> voornamelijk academische bronnen. Deze pagina bevat een overzicht van al deze bronnen en de artikelen waarin ze voorkomen.',
            'en'    => 'The content of %1$s is based on <strong>%2$s</strong> sources, most of them academic. This page lists every source and the articles that cite it.',
            'pt'    => 'O conteúdo de %1$s se baseia em <strong>%2$s</strong> fontes, em sua maioria acadêmicas. Esta página lista todas as fontes e os artigos em que elas aparecem.',
            'lang'  => true,
        ),
        'bronnen_zoek'                => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Zoekveld',
            'nl'    => 'Zoek op auteur of titel',
            'en'    => 'Search by author or title',
            'pt'    => 'Busque por autor ou título',
        ),
        'bronnen_geen'                => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Niets gevonden',
            'nl'    => 'Geen bron gevonden.',
            'en'    => 'No source found.',
            'pt'    => 'Nenhuma fonte encontrada.',
        ),
        'bronnen_nav'                 => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Letters (voor schermlezers)',
            'nl'    => 'Navigeer op beginletter',
            'en'    => 'Jump to letter',
            'pt'    => 'Ir para a letra',
        ),
        'bronnen_geciteerd'           => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Geciteerd in',
            'nl'    => 'Geciteerd in:',
            'en'    => 'Cited in:',
            'pt'    => 'Citado em:',
        ),
        'bronnen_schema'              => array(
            'groep' => 'Bronnenlijst',
            'label' => 'Naam voor Google',
            'nl'    => 'Bibliografie',
            'en'    => 'Bibliography',
            'pt'    => 'Bibliografia',
        ),

        // Praktijkblok (sinds 3.20.0).
        'praktijkblok_kop'            => array(
            'groep' => 'Praktijkblok',
            'label' => 'Kop van een nieuw praktijkblok',
            'nl'    => 'Uit de trainingspraktijk',
            'en'    => 'From the training room',
            'pt'    => 'Da prática de treinamento',
        ),

        // Tooltips.
        'tooltip_toon'                => array(
            'groep' => 'Tooltips',
            'label' => 'Uitleg openen, voor schermlezers',
            'nl'    => 'Toon definitie van %s',
            'en'    => 'Show the explanation of %s',
            'pt'    => 'Mostrar a explicação de %s',
        ),

        // Formulieren en cursusdata.
        'groep'                       => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Groep met nummer',
            'nl'    => 'Groep %d',
            'en'    => 'Group %d',
            'pt'    => 'Turma %d',
        ),
        'kies_groep'                  => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Keuzelijst',
            'nl'    => 'Kies een groep',
            'en'    => 'Choose a group',
            'pt'    => 'Escolha uma turma',
        ),
        'datum_verplicht'             => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Datumkeuze verplicht',
            'nl'    => 'Kies een groep of de wachtlijst.',
            'en'    => 'Choose a group or the waiting list.',
            'pt'    => 'Escolha uma turma ou a lista de espera.',
        ),
        'geen_data'                   => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Geen startmomenten',
            'nl'    => 'Neem contact op voor de eerstvolgende startdata.',
            'en'    => 'Get in touch for the next start dates.',
            'pt'    => 'Entre em contato para saber as próximas datas.',
        ),
        'wachtlijst_tekst'            => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Geen nieuwe groep, met wachtlijst (%s is de link)',
            'nl'    => 'Er staat nog geen nieuwe groep gepland. Wil je deze training volgen? %s en je hoort het als eerste wanneer de volgende groep van start gaat!',
            'en'    => 'No new group has been scheduled yet. Keen to join this training? %s and you will be the first to hear when the next group starts!',
            'pt'    => 'Ainda não há nova turma agendada. Quer fazer este treinamento? %s e seja o primeiro a saber quando a próxima turma começar!',
        ),
        'wachtlijst_link'             => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Link naar het wachtlijstformulier',
            'nl'    => 'Zet jezelf op de wachtlijst',
            'en'    => 'Join the waiting list',
            'pt'    => 'Entre na lista de espera',
        ),
        // Trainingspagina (3.30.0).
        'dienst_opdrachtgevers'       => array(
            'groep' => 'Trainingspagina',
            'label' => 'Kop boven logo’s op dienstenpagina’s',
            'nl'    => 'Een greep uit onze opdrachtgevers',
            'en'    => 'Some of our clients',
            'pt'    => 'Alguns dos nossos clientes',
        ),
        'dienst_wachtlijst_titel'     => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijst bij de inschrijving',
            'nl'    => 'Wachtlijst voor de volgende groep',
            'en'    => 'Waiting list for the next group',
            'pt'    => 'Lista de espera para a próxima turma',
        ),
        'dienst_wachtlijst_tabs'      => array(
            'groep' => 'Trainingspagina',
            'label' => 'Tabbladen bij de wachtlijst',
            'nl'    => 'Wachtlijst of oriëntatiegesprek',
            'en'    => 'Waiting list or introductory call',
            'pt'    => 'Lista de espera ou conversa inicial',
        ),
        'groep_vrij'                  => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: status nog plekken vrij',
            'nl'    => 'Nog plekken vrij',
            'en'    => 'Places available',
            'pt'    => 'Vagas abertas',
        ),
        'groep_laatste'               => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: status laatste plekken',
            'nl'    => 'Laatste plekken',
            'en'    => 'Last places',
            'pt'    => 'Últimas vagas',
        ),
        'groep_vol'                   => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: status vol',
            'nl'    => 'Vol',
            'en'    => 'Full',
            'pt'    => 'Esgotada',
        ),
        'groep_start'                 => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: kop (%s is de eerste dag)',
            'nl'    => 'Start %s',
            'en'    => 'Starts %s',
            'pt'    => 'Início em %s',
        ),
        'groep_tijd_scheiding'        => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: teken tussen datum en lestijd',
            'nl'    => '·',
            'en'    => '·',
            'pt'    => '·',
        ),
        'groep_rij_tijd'              => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijstkaart: label van de rij met de lestijd',
            'nl'    => 'Tijd',
            'en'    => 'Time',
            'pt'    => 'Horário',
        ),
        'groep_rij_waar'              => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart en wachtlijstkaart: label van de rij met de plaats',
            'nl'    => 'Waar',
            'en'    => 'Where',
            'pt'    => 'Onde',
        ),
        'groep_dag'                   => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: dag met nummer',
            'nl'    => 'Dag %d',
            'en'    => 'Day %d',
            'pt'    => 'Dia %d',
        ),
        'groep_inschrijven'           => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: link (%d is het groepsnummer)',
            'nl'    => 'Schrijf je in voor groep %d',
            'en'    => 'Sign up for group %d',
            'pt'    => 'Inscreva-se na turma %d',
        ),
        'groep_excl_btw'              => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: bij de prijs',
            'nl'    => 'excl. btw',
            'en'    => 'excl. VAT',
            'pt'    => 'sem impostos',
        ),
        // Cursusvarianten (3.43.0).
        'variant_dag'                 => array(
            'groep' => 'Trainingspagina',
            'label' => 'Variant van één dag (keuze, groepskaart, feitenkaart, formulier)',
            'nl'    => '1 dag',
            'en'    => '1 day',
            'pt'    => '1 dia',
        ),
        'variant_dagen'               => array(
            'groep' => 'Trainingspagina',
            'label' => 'Variant van meer dagen (%d is het aantal dagen)',
            'nl'    => '%d dagen',
            'en'    => '%d days',
            'pt'    => '%d dias',
        ),
        'variant_keuze'               => array(
            'groep' => 'Trainingspagina',
            'label' => 'Variantkeuze: naam voor schermlezers',
            'nl'    => 'Kies het aantal dagen',
            'en'    => 'Choose the number of days',
            'pt'    => 'Escolha o número de dias',
        ),
        'prijs_zin'                   => array(
            'groep' => 'Trainingspagina',
            'label' => 'Blok Prijs van de training (%s is de prijs of de prijzen per variant)',
            'nl'    => 'De training kost %s, exclusief btw.',
            'en'    => 'The training costs %s, excluding VAT.',
            'pt'    => 'O treinamento custa %s, sem impostos.',
        ),
        'prijs_variant'               => array(
            'groep' => 'Trainingspagina',
            'label' => 'Blok Prijs van de training: prijs van een variant (%1$s prijs, %2$s aantal dagen)',
            'nl'    => '%1$s voor %2$s',
            'en'    => '%1$s for %2$s',
            'pt'    => '%1$s para %2$s',
        ),
        'lijst_en'                    => array(
            'groep' => 'Trainingspagina',
            'label' => 'Laatste woord in een reeks data (3, 10 en 17 maart)',
            'nl'    => 'en',
            'en'    => 'and',
            'pt'    => 'e',
        ),
        'groep_wachtlijst_vraag'      => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: regel onder de kaarten',
            'nl'    => 'Past geen datum?',
            'en'    => 'No date that suits you?',
            'pt'    => 'Nenhuma data serve?',
        ),
        'groep_wachtlijst_link'       => array(
            'groep' => 'Trainingspagina',
            'label' => 'Groepskaart: link naar de wachtlijst',
            'nl'    => 'Zet mij op de wachtlijst',
            'en'    => 'Put me on the waiting list',
            'pt'    => 'Quero entrar na lista de espera',
        ),
        'groep_wachtlijst_optie'      => array(
            'groep' => 'Trainingspagina',
            'label' => 'Keuzelijst: geen groep, wel de wachtlijst',
            'nl'    => 'Ik kan dan niet. Zet mij op de wachtlijst.',
            'en'    => 'I can\'t make it then. Put me on the waiting list.',
            'pt'    => 'Não posso nessas datas. Quero entrar na lista de espera.',
        ),
        'artikel_lees'                => array(
            'groep' => 'Home',
            'label' => 'Laatste artikelen: link op de kaart',
            'nl'    => 'Lees het artikel',
            'en'    => 'Read the article',
            'pt'    => 'Leia o artigo',
        ),
        'archief_blog'                => array(
            'groep' => 'Archieven',
            'label' => 'Archiefkop: label op het blogoverzicht',
            'nl'    => 'Blog',
            'en'    => 'Blog',
            'pt'    => 'Blog',
        ),
        'archief_categorie'           => array(
            'groep' => 'Archieven',
            'label' => 'Archiefkop: label op een categorie',
            'nl'    => 'Categorie',
            'en'    => 'Category',
            'pt'    => 'Categoria',
        ),
        'archief_zoeken'              => array(
            'groep' => 'Archieven',
            'label' => 'Archiefkop: label op de zoekresultaten',
            'nl'    => 'Zoeken',
            'en'    => 'Search',
            'pt'    => 'Busca',
        ),
        'archief_profiel'             => array(
            'groep' => 'Archieven',
            'label' => 'Auteurskop: label boven de naam',
            'nl'    => 'Profiel',
            'en'    => 'Profile',
            'pt'    => 'Perfil',
        ),
        'archief_resultaten_voor'     => array(
            'groep' => 'Archieven',
            'label' => 'Zoekresultaten: titel (%s is de zoekterm)',
            'nl'    => 'Resultaten voor %s',
            'en'    => 'Results for %s',
            'pt'    => 'Resultados para %s',
        ),
        'archief_n_resultaten'        => array(
            'groep' => 'Archieven',
            'label' => 'Zoekresultaten: aantal (%d is het aantal)',
            'nl'    => '%d resultaten',
            'en'    => '%d results',
            'pt'    => '%d resultados',
        ),
        'archief_n_resultaten_1'      => array(
            'groep' => 'Archieven',
            'label' => 'Zoekresultaten: aantal bij één resultaat',
            'nl'    => '%d resultaat',
            'en'    => '%d result',
            'pt'    => '%d resultado',
        ),
        'archief_zoek_artikelen'      => array(
            'groep' => 'Archieven',
            'label' => 'Zoekveld op blog en categorie',
            'nl'    => 'Zoek in de artikelen',
            'en'    => 'Search the articles',
            'pt'    => 'Pesquise nos artigos',
        ),
        'archief_zoek_site'           => array(
            'groep' => 'Archieven',
            'label' => 'Zoekveld op de zoekresultaten',
            'nl'    => 'Zoek op de site',
            'en'    => 'Search the site',
            'pt'    => 'Pesquise no site',
        ),
        'archief_zoek_begrip'         => array(
            'groep' => 'Archieven',
            'label' => 'Zoekveld bij de begrippen',
            'nl'    => 'Zoek een begrip',
            'en'    => 'Search the glossary',
            'pt'    => 'Procure um termo',
        ),
        'archief_zoek_tool'           => array(
            'groep' => 'Archieven',
            'label' => 'Zoekveld bij de tools',
            'nl'    => 'Zoek een tool',
            'en'    => 'Search the tools',
            'pt'    => 'Procure uma ferramenta',
        ),
        'archief_zoekknop'            => array(
            'groep' => 'Archieven',
            'label' => 'Knop van het zoekveld',
            'nl'    => 'Zoeken',
            'en'    => 'Search',
            'pt'    => 'Buscar',
        ),
        'archief_alle'                => array(
            'groep' => 'Archieven',
            'label' => 'Filterrij: alle artikelen',
            'nl'    => 'Alle artikelen',
            'en'    => 'All articles',
            'pt'    => 'Todos os artigos',
        ),
        'archief_alle_kort'           => array(
            'groep' => 'Archieven',
            'label' => 'Alfabet: alle begrippen',
            'nl'    => 'Alle',
            'en'    => 'All',
            'pt'    => 'Todos',
        ),
        'archief_filter'              => array(
            'groep' => 'Archieven',
            'label' => 'Filterrij: naam (voor schermlezers)',
            'nl'    => 'Categorieën',
            'en'    => 'Categories',
            'pt'    => 'Categorias',
        ),
        'archief_alfabet'             => array(
            'groep' => 'Archieven',
            'label' => 'Alfabet: naam (voor schermlezers)',
            'nl'    => 'Alfabet',
            'en'    => 'Alphabet',
            'pt'    => 'Alfabeto',
        ),
        'archief_gidsen'              => array(
            'groep' => 'Archieven',
            'label' => 'Gidsen: label',
            'nl'    => 'Gidsen',
            'en'    => 'Guides',
            'pt'    => 'Guias',
        ),
        'archief_gidsen_kop'          => array(
            'groep' => 'Archieven',
            'label' => 'Gidsen: kop op het blogoverzicht',
            'nl'    => 'Begin bij de basis',
            'en'    => 'Start with the basics',
            'pt'    => 'Comece pelo básico',
        ),
        'archief_gids_kop'            => array(
            'groep' => 'Archieven',
            'label' => 'Gidsen: kop op een categorie',
            'nl'    => 'Lees eerst de gids',
            'en'    => 'Read the guide first',
            'pt'    => 'Leia o guia primeiro',
        ),
        'archief_gids_lees'           => array(
            'groep' => 'Archieven',
            'label' => 'Gidsen: link op de kaart',
            'nl'    => 'Lees de gids',
            'en'    => 'Read the guide',
            'pt'    => 'Leia o guia',
        ),
        'archief_artikelen'           => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: label',
            'nl'    => 'Artikelen',
            'en'    => 'Articles',
            'pt'    => 'Artigos',
        ),
        'archief_resultaten'          => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: label op de zoekresultaten',
            'nl'    => 'Resultaten',
            'en'    => 'Results',
            'pt'    => 'Resultados',
        ),
        'archief_atotz'               => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: label bij de begrippen',
            'nl'    => 'Van A tot Z',
            'en'    => 'From A to Z',
            'pt'    => 'De A a Z',
        ),
        'archief_nieuwste'            => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: kop op het blogoverzicht',
            'nl'    => 'Nieuwste artikelen',
            'en'    => 'Latest articles',
            'pt'    => 'Artigos mais recentes',
        ),
        'archief_alle_over'           => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: kop op een categorie (%s is de categorie)',
            'nl'    => 'Alle artikelen over %s',
            'en'    => 'All articles on %s',
            'pt'    => 'Todos os artigos sobre %s',
        ),
        'archief_alle_soort'          => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: kop bij begrippen en tools (%s is de soort)',
            'nl'    => 'Alle %s',
            'en'    => 'All %s',
            'pt'    => 'Todos os %s',
        ),
        'archief_pagina_van'          => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: kop op de zoekresultaten',
            'nl'    => 'Pagina %1$d van %2$d',
            'en'    => 'Page %1$d of %2$d',
            'pt'    => 'Página %1$d de %2$d',
        ),
        'archief_van'                 => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: kop op een auteurspagina (%s is de voornaam)',
            'nl'    => 'Artikelen van %s',
            'en'    => 'Articles by %s',
            'pt'    => 'Artigos de %s',
        ),
        'archief_soort_artikel'       => array(
            'groep' => 'Archieven',
            'label' => 'Zoekresultaten: soort van een artikel',
            'nl'    => 'Artikel',
            'en'    => 'Article',
            'pt'    => 'Artigo',
        ),
        'archief_soort_pagina'        => array(
            'groep' => 'Archieven',
            'label' => 'Zoekresultaten: soort van een pagina',
            'nl'    => 'Pagina',
            'en'    => 'Page',
            'pt'    => 'Página',
        ),
        'archief_volgende'            => array(
            'groep' => 'Archieven',
            'label' => 'Paginering: volgende',
            'nl'    => 'Volgende',
            'en'    => 'Next',
            'pt'    => 'Próxima',
        ),
        'archief_vorige'              => array(
            'groep' => 'Archieven',
            'label' => 'Paginering: vorige',
            'nl'    => 'Vorige',
            'en'    => 'Previous',
            'pt'    => 'Anterior',
        ),
        'archief_paginering'          => array(
            'groep' => 'Archieven',
            'label' => 'Paginering: naam (voor schermlezers)',
            'nl'    => 'Paginering',
            'en'    => 'Pagination',
            'pt'    => 'Paginação',
        ),
        'archief_geen'                => array(
            'groep' => 'Archieven',
            'label' => 'Artikelraster: als er niets is',
            'nl'    => 'Niets gevonden. Probeer een ander woord.',
            'en'    => 'Nothing found. Try another word.',
            'pt'    => 'Nada encontrado. Tente outra palavra.',
        ),
        'archief_meer_over'           => array(
            'groep' => 'Archieven',
            'label' => 'Auteurskop: link naar de profielpagina (%s is de voornaam)',
            'nl'    => 'Meer over %s',
            'en'    => 'More about %s',
            'pt'    => 'Mais sobre %s',
        ),
        'contact_telefoon'            => array(
            'groep' => 'Contact',
            'label' => 'Contactgegevens: label telefoon',
            'nl'    => 'Telefoon',
            'en'    => 'Phone',
            'pt'    => 'Telefone',
        ),
        'contact_whatsapp'            => array(
            'groep' => 'Contact',
            'label' => 'Contactgegevens: label WhatsApp',
            'nl'    => 'WhatsApp',
            'en'    => 'WhatsApp',
            'pt'    => 'WhatsApp',
        ),
        'contact_email'               => array(
            'groep' => 'Contact',
            'label' => 'Contactgegevens: label e-mail',
            'nl'    => 'E-mail',
            'en'    => 'Email',
            'pt'    => 'E-mail',
        ),
        'contact_adres'               => array(
            'groep' => 'Contact',
            'label' => 'Contactgegevens: label adres',
            'nl'    => 'Adres',
            'en'    => 'Address',
            'pt'    => 'Endereço',
        ),
        'contact_maps'                => array(
            'groep' => 'Contact',
            'label' => 'Contactgegevens: link onder het adres',
            'nl'    => 'Bekijk op Google Maps',
            'en'    => 'View on Google Maps',
            'pt'    => 'Ver no Google Maps',
        ),
        'review_google_bron'          => array(
            'groep' => 'Trainingspagina',
            'label' => 'Review: bron bij een Google-review',
            'nl'    => 'Google-review',
            'en'    => 'Google review',
            'pt'    => 'Avaliação no Google',
        ),
        'groep_wachtlijst_status'     => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijstkaart: status',
            'nl'    => 'Wachtlijst',
            'en'    => 'Waiting list',
            'pt'    => 'Lista de espera',
        ),
        'groep_wachtlijst_label'      => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijstkaart: label',
            'nl'    => 'Volgende groep',
            'en'    => 'Next group',
            'pt'    => 'Próxima turma',
        ),
        'groep_wachtlijst_kop'        => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijstkaart: kop',
            'nl'    => 'Nog geen datum gepland',
            'en'    => 'No date scheduled yet',
            'pt'    => 'Ainda sem data marcada',
        ),
        'groep_wachtlijst_zin'        => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijstkaart: zin',
            'nl'    => 'Zet jezelf op de wachtlijst en je hoort als eerste wanneer de volgende groep start.',
            'en'    => 'Join the waiting list and be the first to hear when the next group starts.',
            'pt'    => 'Entre na lista de espera e seja o primeiro a saber quando a próxima turma começar.',
        ),
        'held_kerngegevens'           => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held: naam van de feitenkaart (voor schermlezers)',
            'nl'    => 'Kerngegevens',
            'en'    => 'Key facts',
            'pt'    => 'Dados principais',
        ),
        'held_volgende_start'         => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held: label van de eerstvolgende start',
            'nl'    => 'Volgende start',
            'en'    => 'Next start',
            'pt'    => 'Próximo início',
        ),
        'held_duur'                   => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held: label van de duur (alleen met cursusvarianten)',
            'nl'    => 'Duur',
            'en'    => 'Duration',
            'pt'    => 'Duração',
        ),
        // Netwerkkaart (3.36.0): aanwijzing onder in de klikbare kaart (branding.md, Klikbare kaart).
        'netwerk_naar'                => array(
            'groep' => 'Over',
            'label' => 'Netwerkkaart: tekstlink onder in de kaart',
            'nl'    => 'Naar de site',
            'en'    => 'Visit the site',
            'pt'    => 'Visitar o site',
        ),
        'held_op_google'              => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held en USP-strook: achter het Google-cijfer',
            'nl'    => 'op Google',
            'en'    => 'on Google',
            'pt'    => 'no Google',
        ),
        'founder_citaat'              => array(
            'groep' => 'Trainingspagina',
            'label' => 'Founder-citaat: het netwerkcitaat',
            'nl'    => 'Het vermogen om anderen te bereiken was, is en blijft doorslaggevend.',
            'en'    => 'The ability to reach others was, is and remains decisive.',
            'pt'    => 'A capacidade de alcançar os outros foi, é e continua sendo decisiva.',
        ),
        'founder_rol'                 => array(
            'groep' => 'Trainingspagina',
            'label' => 'Founder-citaat: rol (%s is de naam van de site)',
            'nl'    => 'Oprichter van %s',
            'en'    => 'Founder of %s',
            'pt'    => 'Fundador da %s',
        ),
        'formulierportret_citaat'     => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Citaat bij het formulierportret',
            'nl'    => 'Hoe goed je ook bent in je vak, je succes hangt af van je vermogen om anderen te bereiken. Precies daarin trainen wij professionals.',
            'en'    => 'No matter how good you are at what you do, your success depends on your ability to reach others. That’s exactly what we train professionals to do.',
            'pt'    => 'Por melhor que você seja no que faz, seu sucesso depende da sua capacidade de se conectar com as pessoas. É exatamente isso que ensinamos aos profissionais.',
        ),
        'formulierportret_rol'        => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Rol onder het formulierportret',
            'nl'    => 'Oprichter van School for Professionals',
            'en'    => 'Founder of School for Professionals',
            'pt'    => 'Fundador da School for Professionals',
        ),
        'formulierportret_alt'        => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Alternatieve tekst van het formulierportret',
            'nl'    => 'Stephan Borggreve in een witte trui, glimlachend aan tafel',
            'en'    => 'Stephan Borggreve smiling, leaning on a table in a white jumper',
            'pt'    => 'Stephan Borggreve de blusa branca, sorrindo à mesa',
        ),
        'formulier_regel'             => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Regel onder een formulier (%1$s is het telefoonnummer, %2$s het e-mailadres)',
            'nl'    => 'Bel %1$s of mail naar %2$s',
            'en'    => 'Call %1$s or email %2$s',
            'pt'    => 'Ligue para %1$s ou envie um e-mail para %2$s',
        ),
        'formulier_regel_mail'        => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Regel onder een formulier zonder telefoonnummer (%s is het e-mailadres)',
            'nl'    => 'Of mail naar %s',
            'en'    => 'Or email %s',
            'pt'    => 'Ou envie um e-mail para %s',
        ),
        'held_reviews_aantal'         => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held: aantal Google-reviews achter het cijfer (%d is het aantal)',
            'nl'    => '(%d reviews)',
            'en'    => '(%d reviews)',
            'pt'    => '(%d avaliações)',
        ),
        'held_reviews_een'            => array(
            'groep' => 'Trainingspagina',
            'label' => 'Held: één Google-review achter het cijfer',
            'nl'    => '(1 review)',
            'en'    => '(1 review)',
            'pt'    => '(1 avaliação)',
        ),
        'groep_wachtlijst_kernzin'    => array(
            'groep' => 'Trainingspagina',
            'label' => 'Wachtlijststand: kernzin van de sectie Inschrijven',
            'nl'    => 'Er staat nog geen nieuwe groep gepland. Zet jezelf op de wachtlijst en je hoort als eerste wanneer de volgende groep start.',
            'en'    => 'No new group has been scheduled yet. Join the waiting list and you will be the first to hear when the next group starts.',
            'pt'    => 'Ainda não há uma nova turma agendada. Entre na lista de espera e seja o primeiro a saber quando a próxima turma começar.',
        ),
        'verhaal_meer'                => array(
            'groep' => 'Verhaal',
            'label' => 'Uitklaplink onder de eerste alinea (tekst en beeld met lange tekst)',
            'nl'    => 'Lees ons hele verhaal',
            'en'    => 'Read our full story',
            'pt'    => 'Leia a nossa história completa',
        ),
        'verhaal_minder'              => array(
            'groep' => 'Verhaal',
            'label' => 'Uitklaplink als het verhaal open staat',
            'nl'    => 'Minder lezen',
            'en'    => 'Read less',
            'pt'    => 'Ler menos',
        ),
        'keuzehulp_vraag_van'         => array(
            'groep' => 'Keuzehulp',
            'label' => 'Boven de vraag (%1$d is het nummer, %2$d het aantal)',
            'nl'    => 'Vraag %1$d van %2$d',
            'en'    => 'Question %1$d of %2$d',
            'pt'    => 'Pergunta %1$d de %2$d',
        ),
        'keuzehulp_help'              => array(
            'groep' => 'Keuzehulp',
            'label' => 'Link naar de stap Help mij kiezen',
            'nl'    => 'Help mij kiezen',
            'en'    => 'Help me choose',
            'pt'    => 'Me ajude a escolher',
        ),
        'keuzehulp_terug'             => array(
            'groep' => 'Keuzehulp',
            'label' => 'Link een vraag terug',
            'nl'    => 'Terug',
            'en'    => 'Back',
            'pt'    => 'Voltar',
        ),
        'keuzehulp_opnieuw'           => array(
            'groep' => 'Keuzehulp',
            'label' => 'Link onder Help mij kiezen',
            'nl'    => 'Opnieuw beginnen',
            'en'    => 'Start again',
            'pt'    => 'Recomeçar',
        ),
        'keuzehulp_hulp_kop'          => array(
            'groep' => 'Keuzehulp',
            'label' => 'Kop van Help mij kiezen, als het blok geen eigen kop heeft',
            'nl'    => 'Geen probleem, wij helpen je kiezen',
            'en'    => 'No problem, we will help you choose',
            'pt'    => 'Sem problema, nós ajudamos você a escolher',
        ),
        'keuzehulp_plan'              => array(
            'groep' => 'Keuzehulp',
            'label' => 'Knop in Help mij kiezen, als het blok geen eigen knoptekst heeft',
            'nl'    => 'Plan een gesprek',
            'en'    => 'Book a call',
            'pt'    => 'Agende uma conversa',
        ),
        'keuzehulp_nummer'            => array(
            'groep' => 'Keuzehulp',
            'label' => 'Boven het formulier in Help mij kiezen',
            'nl'    => 'Of laat je nummer achter:',
            'en'    => 'Or leave your number:',
            'pt'    => 'Ou deixe seu número:',
        ),
        'usp_bel'                     => array(
            'groep' => 'Trainingspagina',
            'label' => 'USP-strook: knop met het telefoonnummer',
            'nl'    => 'Bel ons',
            'en'    => 'Call us',
            'pt'    => 'Ligue para nós',
        ),
        'usp_regio'                   => array(
            'groep' => 'Trainingspagina',
            'label' => 'USP-strook: naam van de strook (voor schermlezers)',
            'nl'    => 'Waarom %s',
            'en'    => 'Why %s',
            'pt'    => 'Por que a %s',
        ),
        'banner_cursus'               => array(
            'groep' => 'Banner',
            'label' => 'Cursusbanner (%1$s is de training, %2$s de startdatum)',
            'nl'    => 'Nog plekken vrij: %1$s, start %2$s.',
            'en'    => 'Places available: %1$s, starting %2$s.',
            'pt'    => 'Vagas abertas: %1$s, início em %2$s.',
        ),
        'banner_cursus_link'          => array(
            'groep' => 'Banner',
            'label' => 'Link in de cursusbanner',
            'nl'    => 'Schrijf je in',
            'en'    => 'Sign up',
            'pt'    => 'Inscreva-se',
        ),
        'banner_sluit'                => array(
            'groep' => 'Banner',
            'label' => 'Sluitknop (voor schermlezers)',
            'nl'    => 'Sluit deze melding',
            'en'    => 'Close this message',
            'pt'    => 'Fechar este aviso',
        ),
        'banner_regio'                => array(
            'groep' => 'Banner',
            'label' => 'Naam van de banner (voor schermlezers)',
            'nl'    => 'Aankondiging',
            'en'    => 'Announcement',
            'pt'    => 'Aviso',
        ),
        'tijd_vanaf'                  => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Lestijd met alleen een begin',
            'nl'    => 'vanaf %s',
            'en'    => 'from %s',
            'pt'    => 'a partir das %s',
        ),
        'tijd_tot'                    => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Lestijd met alleen een einde',
            'nl'    => 'tot %s',
            'en'    => 'until %s',
            'pt'    => 'até %s',
        ),
        // Ankers van het formulier (3.22.0): per taal, en per site aan te
        // passen. De Nederlandse ankers blijven daarnaast altijd werken.
        'anker_inschrijven'           => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Anker van het inschrijfformulier (zonder #)',
            'nl'    => 'inschrijven',
            'en'    => 'register',
            'pt'    => 'inscricao',
        ),
        'anker_aanvragen'             => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Anker van het aanvraagformulier (zonder #)',
            'nl'    => 'aanvragen',
            'en'    => 'request',
            'pt'    => 'solicitar',
        ),
        'tijd_teken'                  => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Teken tussen uur en minuten op de groepskaart',
            'nl'    => '.',
            'en'    => ':',
            'pt'    => ':',
        ),
        'tijd_uur'                    => array(
            'groep' => 'Formulieren en cursusdata',
            'label' => 'Achter een lestijd',
            'nl'    => 'uur',
            'en'    => '',
            'pt'    => '',
        ),

        // Feitencodes (3.22.0): [sfp_reviews] en [sfp_publicaties] in de
        // taal van de site.
        'feiten_reviews_geen'         => array(
            'groep' => 'Feitencodes',
            'label' => '[sfp_reviews] zonder meting',
            'nl'    => 'ons actuele cijfer lees je op ons Google-bedrijfsprofiel',
            'en'    => 'you can find our current rating on our Google Business Profile',
            'pt'    => 'nossa nota atual está no nosso Perfil da Empresa no Google',
        ),
        'feiten_reviews_een'          => array(
            'groep' => 'Feitencodes',
            'label' => '[sfp_reviews] met één review (%1$s is het cijfer, %2$s het aantal)',
            'nl'    => '%1$s op basis van %2$s review',
            'en'    => '%1$s based on %2$s review',
            'pt'    => '%1$s com base em %2$s avaliação',
        ),
        'feiten_reviews_meer'         => array(
            'groep' => 'Feitencodes',
            'label' => '[sfp_reviews] met meer reviews (%1$s is het cijfer, %2$s het aantal)',
            'nl'    => '%1$s op basis van %2$s reviews',
            'en'    => '%1$s based on %2$s reviews',
            'pt'    => '%1$s com base em %2$s avaliações',
        ),
        'feiten_publicaties_terugval' => array(
            'groep' => 'Feitencodes',
            'label' => '[sfp_publicaties] als er nog niet geteld is',
            'nl'    => 'ruim 200',
            'en'    => 'more than 200',
            'pt'    => 'mais de 200',
        ),

        // WhatsApp.
        'whatsapp_bericht'            => array(
            'groep' => 'WhatsApp',
            'label' => 'Eerste bericht',
            'nl'    => 'Hoi, ik heb een vraag',
            'en'    => 'Hi, I have a question',
            'pt'    => 'Olá, tenho uma dúvida',
        ),

        // Merkwaarden (sinds 3.23.0). De tekst zelf komt uit de merkbron.
        'merkwaarden_grens'           => array(
            'groep' => 'Merkwaarden',
            'label' => 'Label voor de grens in het vlak',
            'nl'    => 'Grens',
            'en'    => 'Boundary',
            'pt'    => 'Limite',
        ),
        'merkwaarden_meer'            => array(
            'groep' => 'Merkwaarden',
            'label' => 'Link onder in een kaart (%s is de waarde)',
            'nl'    => 'Meer over %s',
            'en'    => 'More about %s',
            'pt'    => 'Mais sobre %s',
        ),
        'merkwaarden_kaarten'         => array(
            'groep' => 'Merkwaarden',
            'label' => 'Naam van de drie kaarten (voor schermlezers)',
            'nl'    => 'De drie merkwaarden',
            'en'    => 'The three brand values',
            'pt'    => 'Os três valores de marca',
        ),
        'merkwaarden_geen_slot'       => array(
            'groep' => 'Merkwaarden',
            'label' => 'Melding voor de beheerder als het slot ontbreekt (%s is de taal)',
            'nl'    => 'Alleen voor beheerders: vul de slotzin en de knop (%s) in bij SFP Beheer, Onderdelen, Merkwaarden. Bezoekers zien hier niets.',
            'en'    => 'Admins only: fill in the closing line and the button (%s) in SFP Beheer, Onderdelen, Merkwaarden. Visitors see nothing here.',
            'pt'    => 'Só para administradores: preencha a frase final e o botão (%s) em SFP Beheer, Onderdelen, Merkwaarden. Os visitantes não veem nada aqui.',
        ),
        'merkwaarden_terugval'        => array(
            'groep' => 'Merkwaarden',
            'label' => 'Melding voor de beheerder als de bron niet bereikbaar was',
            'nl'    => 'Alleen voor beheerders: de merkbron was niet bereikbaar of niet te lezen. Dit is de laatst opgehaalde tekst. Zie SFP Beheer, Onderdelen, Merkwaarden.',
            'en'    => 'Admins only: the brand source could not be reached or read. This is the last text fetched. See SFP Beheer, Onderdelen, Merkwaarden.',
            'pt'    => 'Só para administradores: não foi possível acessar ou ler a fonte da marca. Este é o último texto obtido. Veja SFP Beheer, Onderdelen, Merkwaarden.',
        ),
        'merkwaarden_geen_bron'       => array(
            'groep' => 'Merkwaarden',
            'label' => 'Melding voor de beheerder als er geen tekst is',
            'nl'    => 'Alleen voor beheerders: de merkwaarden konden niet worden geladen.',
            'en'    => 'Admins only: the brand values could not be loaded.',
            'pt'    => 'Só para administradores: não foi possível carregar os valores de marca.',
        ),

        // Zelftest: de testpagina (sinds 3.5.0).
        'zelftest_sluiten'            => array(
            'groep' => 'Zelftest',
            'label' => 'Kruisje op de testpagina (voor schermlezers)',
            'nl'    => 'Sluiten',
            'en'    => 'Close',
            'pt'    => 'Fechar',
        ),
        'zelftest_stop'               => array(
            'groep' => 'Zelftest',
            'label' => 'Vraag bij het kruisje tijdens de test',
            'nl'    => 'Weet je zeker dat je stopt? Je antwoorden worden niet bewaard.',
            'en'    => 'Are you sure you want to stop? Your answers will not be saved.',
            'pt'    => 'Tem certeza de que quer parar? Suas respostas não serão salvas.',
        ),
        'zelftest_stop_ja'            => array(
            'groep' => 'Zelftest',
            'label' => 'Knop: stoppen',
            'nl'    => 'Stoppen',
            'en'    => 'Stop',
            'pt'    => 'Parar',
        ),
        'zelftest_stop_nee'           => array(
            'groep' => 'Zelftest',
            'label' => 'Knop: verder met de test',
            'nl'    => 'Verder met de test',
            'en'    => 'Continue the test',
            'pt'    => 'Continuar o teste',
        ),
        // Sinds 3.53.0: incompany (Portfolio, schema) en Keuzehulp vorm.
        'portfolio_logo_alt'          => array(
            'groep' => 'Incompany',
            'label' => 'Portfolio: alt-tekst van een logo (%s is de naam)',
            'nl'    => '%s (logo)',
            'en'    => '%s (logo)',
            'pt'    => '%s (logo)',
        ),
        // Sinds 3.92.0: kop en kernzin van de boekingskaart volgen de gekozen tab
        // (besluit Stephan 15-12-2026). Per tab in het blok te overschrijven.
        'boeking_offerte_kop'         => array(
            'groep' => 'Incompany',
            'label' => 'Boekingskaart, tab offerte (anker offerte): kop',
            'nl'    => 'Een offerte op maat?',
            'en'    => 'A tailored proposal?',
            'pt'    => 'Uma proposta sob medida?',
        ),
        'boeking_offerte_kernzin'     => array(
            'groep' => 'Incompany',
            'label' => 'Boekingskaart, tab offerte (anker offerte): kernzin',
            'nl'    => 'Vertel wat jullie team nodig heeft en je ontvangt een offerte op maat.',
            'en'    => 'Tell us what your team needs and you will receive a tailored proposal.',
            'pt'    => 'Conte o que sua equipe precisa e receba uma proposta sob medida.',
        ),
        'boeking_gesprek_kop'         => array(
            'groep' => 'Incompany',
            'label' => 'Boekingskaart, tab gesprek (anker adviesgesprek): kop',
            'nl'    => 'Eerst even sparren?',
            'en'    => 'Talk it through first?',
            'pt'    => 'Quer conversar primeiro?',
        ),
        'boeking_gesprek_kernzin'     => array(
            'groep' => 'Incompany',
            'label' => 'Boekingskaart, tab gesprek (anker adviesgesprek): kernzin',
            'nl'    => 'Plan een gratis adviesgesprek van 30 minuten met Stephan.',
            'en'    => 'Book a free 30-minute consultation with Stephan.',
            'pt'    => 'Agende uma conversa gratuita de 30 minutos com Stephan.',
        ),
        'incompany_service_type'      => array(
            'groep' => 'Incompany',
            'label' => 'Soort dienst in de gegevens voor Google',
            'nl'    => 'Incompanytraining',
            'en'    => 'In-company training',
            'pt'    => 'Treinamento in company',
        ),
        'kv_naam'                     => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Naam voor schermlezers',
            'nl'    => 'Keuzehulp vorm',
            'en'    => 'Format guide',
            'pt'    => 'Guia de formato',
        ),
        'kv_vraag1'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 1',
            'nl'    => 'Hoeveel collega’s?',
            'en'    => 'How many colleagues?',
            'pt'    => 'Quantos colegas?',
        ),
        'kv_vraag2'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 2',
            'nl'    => 'Afgestemd op jullie praktijk?',
            'en'    => 'Tailored to your practice?',
            'pt'    => 'Adaptado à sua prática?',
        ),
        'kv_vraag3'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 3',
            'nl'    => 'Op eigen tempo leren?',
            'en'    => 'Learn at your own pace?',
            'pt'    => 'Aprender no seu ritmo?',
        ),
        'kv_optie1'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 1, antwoord 1',
            'nl'    => '1',
            'en'    => '1',
            'pt'    => '1',
        ),
        'kv_optie2'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 1, antwoord 2',
            'nl'    => '2-3',
            'en'    => '2-3',
            'pt'    => '2-3',
        ),
        'kv_optie3'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 1, antwoord 3',
            'nl'    => '4-8',
            'en'    => '4-8',
            'pt'    => '4-8',
        ),
        'kv_optie4'                   => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Vraag 1, antwoord 4',
            'nl'    => '9+',
            'en'    => '9+',
            'pt'    => '9+',
        ),
        'kv_ja'                       => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Antwoord ja',
            'nl'    => 'Ja',
            'en'    => 'Yes',
            'pt'    => 'Sim',
        ),
        'kv_nee'                      => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Antwoord nee',
            'nl'    => 'Nee',
            'en'    => 'No',
            'pt'    => 'Não',
        ),
        'kv_regel_start'              => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Regel boven de kaart, voor een keuze',
            'nl'    => 'Past bij teams die maatwerk willen',
            'en'    => 'Suits teams that want a tailored programme',
            'pt'    => 'Ideal para equipes que querem algo sob medida',
        ),
        'kv_regel_gekozen'            => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Regel boven de kaart, na een keuze',
            'nl'    => 'Past het best bij jullie',
            'en'    => 'Best fit for you',
            'pt'    => 'O que melhor se encaixa para vocês',
        ),
        'kv_regel_vraag2'             => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Regel boven de kaart, als vraag 2 nog open is',
            'nl'    => 'Beantwoord ook vraag 2',
            'en'    => 'Please answer question 2 too',
            'pt'    => 'Responda também à pergunta 2',
        ),
        'kv_regel_gesprek'            => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Regel boven de kaart, bij 2 of 3 collega\'s',
            'nl'    => 'Bespreek het in een adviesgesprek',
            'en'    => 'Talk it through in a consultation',
            'pt'    => 'Converse com a gente sobre isso',
        ),
        'kv_incompany_label'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Incompany: label',
            'nl'    => 'Met je team',
            'en'    => 'With your team',
            'pt'    => 'Com a sua equipe',
        ),
        'kv_incompany_titel'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Incompany: titel',
            'nl'    => 'Incompanycursus',
            'en'    => 'In-company course',
            'pt'    => 'Curso in company',
        ),
        'kv_incompany_actie'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Incompany: knop',
            'nl'    => 'Plan een adviesgesprek',
            'en'    => 'Book a consultation',
            'pt'    => 'Agende uma conversa',
        ),
        'kv_incompany_actie2'         => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Incompany: tweede actie',
            'nl'    => 'Maak je begroting',
            'en'    => 'Calculate your budget',
            'pt'    => 'Calcule seu orçamento',
        ),
        'kv_incompany_extra'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Incompany: regel bij 9+ en maatwerk',
            'nl'    => 'Meer dan 8? Meerdere groepen',
            'en'    => 'More than 8? Several groups',
            'pt'    => 'Mais de 8? Vários grupos',
        ),
        'kv_training_label'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Open training: label',
            'nl'    => 'In een groep',
            'en'    => 'In a group',
            'pt'    => 'Em grupo',
        ),
        'kv_training_titel'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Open training: titel',
            'nl'    => 'Open training',
            'en'    => 'Open training',
            'pt'    => 'Treinamento aberto',
        ),
        'kv_training_actie'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Open training: actie',
            'nl'    => 'Bekijk de training',
            'en'    => 'View the training',
            'pt'    => 'Ver o treinamento',
        ),
        'kv_coaching_label'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Coaching: label',
            'nl'    => 'Eén-op-één',
            'en'    => 'One to one',
            'pt'    => 'Individual',
        ),
        'kv_coaching_titel'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Coaching: titel',
            'nl'    => 'Individuele coaching',
            'en'    => 'Individual coaching',
            'pt'    => 'Coaching individual',
        ),
        'kv_coaching_actie'           => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'Coaching: actie',
            'nl'    => 'Bekijk coaching',
            'en'    => 'View coaching',
            'pt'    => 'Ver coaching',
        ),
        'kv_elearning_label'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'E-learning: label',
            'nl'    => 'Online',
            'en'    => 'Online',
            'pt'    => 'Online',
        ),
        'kv_elearning_titel'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'E-learning: titel',
            'nl'    => 'E-learning',
            'en'    => 'E-learning',
            'pt'    => 'E-learning',
        ),
        'kv_elearning_feit1'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'E-learning: regel 1',
            'nl'    => 'Hebben wij niet',
            'en'    => 'We do not offer this',
            'pt'    => 'Não oferecemos',
        ),
        'kv_elearning_feit2'          => array(
            'groep' => 'Keuzehulp vorm',
            'label' => 'E-learning: regel 2',
            'nl'    => 'Alternatief: coaching',
            'en'    => 'Alternative: coaching',
            'pt'    => 'Alternativa: coaching',
        ),
        // Infographics (3.89.0): archief, infographicpagina en het blok in een artikel.
        'ig_titel'                    => array(
            'groep' => 'Infographics',
            'label' => 'Titel van het archief',
            'nl'    => 'Infographics',
            'en'    => 'Infographics',
            'pt'    => 'Infográficos',
        ),
        'ig_kernzin'                  => array(
            'groep' => 'Infographics',
            'label' => 'Kernzin onder de titel van het archief (wat de bezoeker hier vindt)',
            'nl'    => 'Kennis in beeld, om te bekijken, te bewaren en te delen.',
            'en'    => 'Knowledge in pictures, to view, keep and share.',
            'pt'    => 'Conhecimento em imagens, para ver, guardar e compartilhar.',
        ),
        'ig_leeg'                     => array(
            'groep' => 'Infographics',
            'label' => 'Melding bij een archief zonder infographics',
            'nl'    => 'Hier verschijnen binnenkort de eerste infographics.',
            'en'    => 'The first infographics will appear here soon.',
            'pt'    => 'Os primeiros infográficos aparecem aqui em breve.',
        ),
        'ig_bekijk'                   => array(
            'groep' => 'Infographics',
            'label' => 'Pijllink op de kaart als de publicatie geen eigen tekst heeft',
            'nl'    => 'Bekijk de infographic',
            'en'    => 'View the infographic',
            'pt'    => 'Ver o infográfico',
        ),
        'ig_hergebruik_vraag'         => array(
            'groep' => 'Infographics',
            'label' => 'Vraag over hergebruik onder de kaarten',
            'nl'    => 'Mag ik een infographic op mijn website zetten?',
            'en'    => 'May I put an infographic on my website?',
            'pt'    => 'Posso colocar um infográfico no meu site?',
        ),
        'ig_hergebruik_tekst'         => array(
            'groep' => 'Infographics',
            'label' => 'Antwoord op de vraag over hergebruik',
            'nl'    => 'Ja. Open de infographic en kies ‘Delen’. Met de insluitcode plaats je het volledige beeld met een klikbare bronvermelding op je website.',
            'en'    => 'Yes. Open the infographic and choose ‘Share’. The embed code places the full image on your website with a clickable source credit.',
            'pt'    => 'Sim. Abra o infográfico e escolha ‘Compartilhar’. Com o código de incorporação, você coloca a imagem completa no seu site, com a fonte clicável.',
        ),
        'ig_hergebruik_link'          => array(
            'groep' => 'Infographics',
            'label' => 'Link naar een voorbeeld van de insluitcode',
            'nl'    => 'Bekijk een voorbeeld',
            'en'    => 'See an example',
            'pt'    => 'Veja um exemplo',
        ),
        'ig_menu'                     => array(
            'groep' => 'Infographics',
            'label' => 'Link in het footermenu, direct na Blog',
            'nl'    => 'Infographics',
            'en'    => 'Infographics',
            'pt'    => 'Infográficos',
        ),
        'ig_alle'                     => array(
            'groep' => 'Infographics',
            'label' => 'Teruglink naar het archief',
            'nl'    => 'Alle infographics',
            'en'    => 'All infographics',
            'pt'    => 'Todos os infográficos',
        ),
        'ig_delen'                    => array(
            'groep' => 'Infographics',
            'label' => 'Knop Delen en titel van het deelvenster',
            'nl'    => 'Delen',
            'en'    => 'Share',
            'pt'    => 'Compartilhar',
        ),
        'ig_pdf'                      => array(
            'groep' => 'Infographics',
            'label' => 'Knop Pdf',
            'nl'    => 'Pdf',
            'en'    => 'PDF',
            'pt'    => 'PDF',
        ),
        'ig_pdf_klikbaar'             => array(
            'groep' => 'Infographics',
            'label' => 'Downloadbestand in het formulier en de mail: de klikbare pdf',
            'nl'    => 'Klikbare pdf',
            'en'    => 'Clickable PDF',
            'pt'    => 'PDF clicável',
        ),
        'ig_pdf_print'                => array(
            'groep' => 'Infographics',
            'label' => 'Downloadbestand in het formulier en de mail: de printversie',
            'nl'    => 'Printversie (A4)',
            'en'    => 'Print version (A4)',
            'pt'    => 'Versão para impressão (A4)',
        ),
        'ig_lees_kort'                => array(
            'groep' => 'Infographics',
            'label' => 'Link naar de tekstversie, bij de introductie',
            'nl'    => 'Lees als tekst',
            'en'    => 'Read as text',
            'pt'    => 'Ler como texto',
        ),
        'ig_lees_lang'                => array(
            'groep' => 'Infographics',
            'label' => 'Uitklapregel van de tekstversie',
            'nl'    => 'Lees de infographic als tekst',
            'en'    => 'Read the infographic as text',
            'pt'    => 'Leia o infográfico como texto',
        ),
        'ig_vergroot'                 => array(
            'groep' => 'Infographics',
            'label' => 'Naam van de vergrootknop op het beeld (voor schermlezers)',
            'nl'    => 'Vergroot de volledige infographic',
            'en'    => 'Enlarge the full infographic',
            'pt'    => 'Ampliar o infográfico completo',
        ),
        'ig_artikel_link'             => array(
            'groep' => 'Infographics',
            'label' => 'Pijllink op de artikelkaart',
            'nl'    => 'Lees het artikel',
            'en'    => 'Read the article',
            'pt'    => 'Leia o artigo',
        ),
        'ig_boven'                    => array(
            'groep' => 'Infographics',
            'label' => 'Link terug naar boven',
            'nl'    => 'Terug naar boven',
            'en'    => 'Back to top',
            'pt'    => 'Voltar ao topo',
        ),
        'ig_sluiten'                  => array(
            'groep' => 'Infographics',
            'label' => 'Sluitknop van een venster',
            'nl'    => 'Sluiten',
            'en'    => 'Close',
            'pt'    => 'Fechar',
        ),
        'ig_kopieer_link'             => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: regel Kopieer link',
            'nl'    => 'Kopieer link',
            'en'    => 'Copy link',
            'pt'    => 'Copiar link',
        ),
        'ig_kopieer_bron'             => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: regel Kopieer bronvermelding',
            'nl'    => 'Kopieer bronvermelding',
            'en'    => 'Copy source credit',
            'pt'    => 'Copiar crédito da fonte',
        ),
        'ig_kopieer_code'             => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: regel Kopieer insluitcode',
            'nl'    => 'Kopieer insluitcode',
            'en'    => 'Copy embed code',
            'pt'    => 'Copiar código de incorporação',
        ),
        'ig_kopieer'                  => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: kopieerknop',
            'nl'    => 'Kopieer',
            'en'    => 'Copy',
            'pt'    => 'Copiar',
        ),
        'ig_gekopieerd'               => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: bevestiging na het kopiëren',
            'nl'    => 'Gekopieerd.',
            'en'    => 'Copied.',
            'pt'    => 'Copiado.',
        ),
        'ig_kopieer_mislukt'          => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: melding als kopiëren niet lukt',
            'nl'    => 'Kopiëren lukte niet. De tekst is geselecteerd: kopieer hem zelf.',
            'en'    => 'Copying did not work. The text is selected: copy it yourself.',
            'pt'    => 'Não foi possível copiar. O texto está selecionado: copie você mesmo.',
        ),
        'ig_bronlink_voorbeeld'       => array(
            'groep' => 'Infographics',
            'label' => 'Deelvenster: kop boven het voorbeeld van de bronlink',
            'nl'    => 'Zo ziet de bronlink onder het beeld eruit',
            'en'    => 'This is how the source link below the image looks',
            'pt'    => 'Assim fica o link da fonte abaixo da imagem',
        ),
        'ig_infographic'              => array(
            'groep' => 'Infographics',
            'label' => 'Label op de kaart in een artikel, en de wisselknop in het venster',
            'nl'    => 'Infographic',
            'en'    => 'Infographic',
            'pt'    => 'Infográfico',
        ),
        'ig_tekstversie'              => array(
            'groep' => 'Infographics',
            'label' => 'Venster: wisselknop naar de tekstversie',
            'nl'    => 'Tekstversie',
            'en'    => 'Text version',
            'pt'    => 'Versão em texto',
        ),
        'ig_groter'                   => array(
            'groep' => 'Infographics',
            'label' => 'Venster: vergroten',
            'nl'    => 'Vergroten',
            'en'    => 'Zoom in',
            'pt'    => 'Ampliar',
        ),
        'ig_kleiner'                  => array(
            'groep' => 'Infographics',
            'label' => 'Venster: verkleinen',
            'nl'    => 'Verkleinen',
            'en'    => 'Zoom out',
            'pt'    => 'Reduzir',
        ),
        'ig_venster_regio'            => array(
            'groep' => 'Infographics',
            'label' => 'Venster: naam van het schuifgebied (voor schermlezers)',
            'nl'    => 'Infographic en tekstversie',
            'en'    => 'Infographic and text version',
            'pt'    => 'Infográfico e versão em texto',
        ),
        'ig_pdf_titel'                => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: titel',
            'nl'    => 'Pdf ontvangen',
            'en'    => 'Get the PDF',
            'pt'    => 'Receber o PDF',
        ),
        'ig_pdf_uitleg'               => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: wat de bezoeker ontvangt (de bestanden staan eronder)',
            'nl'    => 'Vul je e-mailadres in. Je ontvangt één mail met een tijdelijke downloadlink voor:',
            'en'    => 'Enter your email address. You will receive one email with a temporary download link for:',
            'pt'    => 'Informe seu e-mail. Você recebe um único e-mail com um link temporário para baixar:',
        ),
        'ig_pdf_veld'                 => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: het veld',
            'nl'    => 'E-mailadres',
            'en'    => 'Email address',
            'pt'    => 'E-mail',
        ),
        'ig_pdf_doel'                 => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: waarvoor het adres wordt gebruikt',
            'nl'    => 'We gebruiken je adres alleen om je deze mail te sturen. Je krijgt geen nieuwsbrief.',
            'en'    => 'We use your address only to send you this email. You will not receive a newsletter.',
            'pt'    => 'Usamos seu e-mail apenas para enviar esta mensagem. Você não recebe newsletter.',
        ),
        'ig_pdf_knop'                 => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: de knop',
            'nl'    => 'Mail mij de downloadlink',
            'en'    => 'Email me the download link',
            'pt'    => 'Envie-me o link para baixar',
        ),
        'ig_pdf_ok'                   => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: bevestiging (%d is het aantal uren dat de link werkt)',
            'nl'    => 'De mail is onderweg. De downloadlink werkt %d uur. Niets ontvangen? Kijk ook in je spammap.',
            'en'    => 'The email is on its way. The download link works for %d hours. Nothing received? Check your spam folder too.',
            'pt'    => 'O e-mail está a caminho. O link funciona por %d horas. Não recebeu? Veja também a pasta de spam.',
        ),
        'ig_pdf_ongeldig'             => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: melding bij een ongeldig adres',
            'nl'    => 'Vul een geldig e-mailadres in.',
            'en'    => 'Enter a valid email address.',
            'pt'    => 'Informe um e-mail válido.',
        ),
        'ig_pdf_fout'                 => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: melding als versturen niet lukt',
            'nl'    => 'Versturen lukte niet. Probeer het later opnieuw.',
            'en'    => 'Sending did not work. Please try again later.',
            'pt'    => 'Não foi possível enviar. Tente novamente mais tarde.',
        ),
        'ig_pdf_teveel'               => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: melding bij te veel aanvragen',
            'nl'    => 'Te veel aanvragen. Probeer het later opnieuw.',
            'en'    => 'Too many requests. Please try again later.',
            'pt'    => 'Muitos pedidos. Tente novamente mais tarde.',
        ),
        'ig_pdf_verlopen'             => array(
            'groep' => 'Infographics',
            'label' => 'Downloadformulier: melding bij een verlopen link',
            'nl'    => 'Deze downloadlink is verlopen. Vraag hier een nieuwe aan.',
            'en'    => 'This download link has expired. Request a new one here.',
            'pt'    => 'Este link expirou. Peça um novo aqui.',
        ),
        'ig_mail_onderwerp'           => array(
            'groep' => 'Infographics',
            'label' => 'Downloadmail: onderwerp (%s is de titel)',
            'nl'    => 'Je download: %s',
            'en'    => 'Your download: %s',
            'pt'    => 'Seu download: %s',
        ),
        'ig_mail_proef_onderwerp'     => array(
            'groep' => 'Infographics',
            'label' => 'Proefmail aan de beheerder: onderwerp (%s is het gewone onderwerp)',
            'nl'    => 'Proef: %s',
            'en'    => 'Test: %s',
            'pt'    => 'Teste: %s',
        ),
        'ig_mail_proef'               => array(
            'groep' => 'Infographics',
            'label' => 'Proefmail aan de beheerder: eerste regel',
            'nl'    => 'Dit is een proefmail uit de testmodus. Bezoekers kunnen deze downloads nog niet aanvragen.',
            'en'    => 'This is a test email from test mode. Visitors cannot request these downloads yet.',
            'pt'    => 'Este é um e-mail de teste do modo de teste. Os visitantes ainda não podem pedir estes arquivos.',
        ),
        'ig_mail_intro'               => array(
            'groep' => 'Infographics',
            'label' => 'Downloadmail: eerste regel (%s is de titel)',
            'nl'    => 'Je vroeg de downloadbestanden aan van de infographic "%s". Hier zijn je links.',
            'en'    => 'You requested the download files for the infographic "%s". Here are your links.',
            'pt'    => 'Você pediu os arquivos do infográfico "%s". Aqui estão os seus links.',
        ),
        'ig_mail_geldig'              => array(
            'groep' => 'Infographics',
            'label' => 'Downloadmail: geldigheid (%1$d is het aantal uren, %2$s het adres van de pagina)',
            'nl'    => 'De links werken %1$d uur. Daarna vraag je op de pagina een nieuwe aan: %2$s',
            'en'    => 'The links work for %1$d hours. After that, request new ones on the page: %2$s',
            'pt'    => 'Os links funcionam por %1$d horas. Depois, peça novos na página: %2$s',
        ),
        'ig_mail_slot'                => array(
            'groep' => 'Infographics',
            'label' => 'Downloadmail: waarom iemand deze mail krijgt (%s is het domein)',
            'nl'    => 'Je ontvangt deze ene mail omdat je e-mailadres is ingevuld op %s. Je bent nergens voor ingeschreven.',
            'en'    => 'You receive this single email because your address was entered on %s. You have not been subscribed to anything.',
            'pt'    => 'Você recebe este único e-mail porque seu endereço foi informado em %s. Você não foi inscrito em nada.',
        ),
    );

    return $register;
}

/**
 * De standaardtekst in de taal van de site.
 *
 * @param  string      $sleutel Sleutel uit het register.
 * @param  string|null $taal    nl, en of pt; null voor de taal van de site.
 * @return string
 */
function sfp_page_config_tekst_standaard( $sleutel, $taal = null ) {
    $register = sfp_page_config_teksten_register();
    if ( ! isset( $register[ $sleutel ] ) ) {
        return '';
    }
    $taal  = null === $taal ? sfp_page_config_taal() : $taal;
    $regel = $register[ $sleutel ];
    if ( isset( $regel['artikel'] ) ) {
        $alle = function_exists( 'sfp_page_config_artikel_teksten' ) ? sfp_page_config_artikel_teksten() : array();
        if ( isset( $alle[ $taal ][ $regel['artikel'] ] ) ) {
            return (string) $alle[ $taal ][ $regel['artikel'] ];
        }
        return isset( $alle['en'][ $regel['artikel'] ] ) ? (string) $alle['en'][ $regel['artikel'] ] : '';
    }
    return isset( $regel[ $taal ] ) ? (string) $regel[ $taal ] : '';
}

/**
 * Waar de eigen tekst van de site staat, als pad in sfp_settings.
 *
 * @param  string $sleutel Sleutel uit het register.
 * @return string
 */
function sfp_page_config_tekst_pad( $sleutel ) {
    $register = sfp_page_config_teksten_register();
    return isset( $register[ $sleutel ]['opslag'] ) ? $register[ $sleutel ]['opslag'] : 'teksten.' . $sleutel;
}

/**
 * De eigen tekst van de site, of '' als de site de standaard volgt.
 *
 * @param  string $sleutel Sleutel uit het register.
 * @return string
 */
function sfp_page_config_tekst_eigen( $sleutel ) {
    $waarde = sfp_page_config_pad_lees( sfp_page_config_instellingen(), sfp_page_config_tekst_pad( $sleutel ) );
    return is_scalar( $waarde ) ? trim( (string) $waarde ) : '';
}

/**
 * Eén tekst voor de bezoeker: de eigen tekst van de site, anders de standaard.
 *
 * @param  string $sleutel Sleutel uit het register.
 * @return string
 */
function sfp_page_config_tekst( $sleutel ) {
    $eigen = sfp_page_config_tekst_eigen( $sleutel );
    if ( '' !== $eigen ) {
        return $eigen;
    }
    if ( 'whatsapp_bericht' === $sleutel ) {
        // Tot en met 2.12.0 stond het bericht in een eigen instelling.
        $oud = trim( (string) sfp_page_config_get_setting( 'whatsapp_message', '' ) );
        if ( '' !== $oud ) {
            return $oud;
        }
    }
    return sfp_page_config_tekst_standaard( $sleutel );
}

/**
 * Een tekst met ingevulde waarden. Een eigen tekst waarin het invulteken
 * ontbreekt of kapot is, valt terug op de standaard in plaats van een fout.
 *
 * @param  string $sleutel Sleutel uit het register.
 * @param  mixed  ...$args Waarden voor de invultekens.
 * @return string
 */
function sfp_page_config_tekst_f( $sleutel, ...$args ) {
    $tekst = sfp_page_config_tekst( $sleutel );
    try {
        return vsprintf( $tekst, $args );
    } catch ( \Throwable $e ) {
        try {
            return vsprintf( sfp_page_config_tekst_standaard( $sleutel ), $args );
        } catch ( \Throwable $e2 ) {
            return $tekst;
        }
    }
}

add_filter( 'sfp_page_config_artikel_tekst', 'sfp_page_config_teksten_artikel_filter', 5, 2 );

/**
 * Een label van de artikelopmaak dat op het scherm Teksten is aangepast.
 *
 * @param  string $waarde  De standaardtekst.
 * @param  string $sleutel Sleutel in includes/artikel-teksten.php.
 * @return string
 */
function sfp_page_config_teksten_artikel_filter( $waarde, $sleutel ) {
    static $kaart = null;
    if ( null === $kaart ) {
        $kaart = array();
        foreach ( sfp_page_config_teksten_register() as $id => $regel ) {
            if ( isset( $regel['artikel'] ) ) {
                $kaart[ $regel['artikel'] ] = $id;
            }
        }
    }
    if ( isset( $kaart[ $sleutel ] ) ) {
        $eigen = sfp_page_config_tekst_eigen( $kaart[ $sleutel ] );
        if ( '' !== $eigen ) {
            return $eigen;
        }
    }
    return $waarde;
}

/**
 * Een datum in de taal van de site.
 *
 * Nederlands gebruikt de eigen namen van de plugin (onafhankelijk van een
 * taalpakket); andere talen volgen WordPress.
 *
 * @param  string $date_string Datum, bijvoorbeeld 2026-10-11.
 * @param  string $format      short, long of een PHP-datumformaat.
 * @return string
 */
function sfp_page_config_format_datum( $date_string, $format = 'short' ) {
    if ( 'nl' === sfp_page_config_taal() ) {
        return sfp_page_config_format_date_nl( $date_string, $format );
    }
    $ts = strtotime( (string) $date_string );
    if ( ! $ts ) {
        return '';
    }
    if ( 'short' === $format ) {
        $format = 'D j M';
    } elseif ( 'long' === $format ) {
        $format = 'l j F Y';
    }
    $uit = wp_date( $format, $ts );
    return $uit ? (string) $uit : '';
}

/**
 * Een lestijd in de taal van de site.
 *
 * @param  string $start     "HH:MM" of leeg.
 * @param  string $eind      "HH:MM" of leeg.
 * @param  string $separator Tussen begin en einde.
 * @param  string $suffix    Achter de tijd; null voor de tekst van de site.
 * @return string
 */
function sfp_page_config_format_lestijd( $start, $eind, $separator = ' - ', $suffix = null ) {
    $start = sfp_page_config_sanitize_time( $start );
    $eind  = sfp_page_config_sanitize_time( $eind );
    if ( null === $suffix ) {
        $uur    = sfp_page_config_tekst( 'tijd_uur' );
        $suffix = '' !== $uur ? ' ' . $uur : '';
    }
    if ( '' !== $start && '' !== $eind ) {
        $body = $start . $separator . $eind;
    } elseif ( '' !== $start ) {
        $body = sfp_page_config_tekst_f( 'tijd_vanaf', $start );
    } elseif ( '' !== $eind ) {
        $body = sfp_page_config_tekst_f( 'tijd_tot', $eind );
    } else {
        return '';
    }
    return $body . $suffix;
}

/**
 * Namen van de berichttypes begrippen en tool in de taal van de site, voor
 * een site waar de plugin het berichttype registreert zonder dat er iets is
 * overgenomen (sinds 3.15.0). Gelijk aan wat de snippets per taal zetten.
 * Geen tekst op het scherm Teksten: de namen in het beheer zijn een besluit
 * per netwerk, niet per site.
 *
 * @param  string      $type begrippen of tool.
 * @param  string|null $taal nl, en of pt; null voor de taal van de site.
 * @return array{meervoud: string, enkelvoud: string}
 */
function sfp_page_config_berichttype_namen( $type, $taal = null ) {
    $taal  = null === $taal ? sfp_page_config_taal() : $taal;
    $namen = array(
        'begrippen' => array(
            'nl' => array(
                'meervoud'  => 'Begrippen',
                'enkelvoud' => 'Begrip',
            ),
            'en' => array(
                'meervoud'  => 'Glossary',
                'enkelvoud' => 'Term',
            ),
            'pt' => array(
                'meervoud'  => 'Glossario',
                'enkelvoud' => 'Termo',
            ),
        ),
        'tool'      => array(
            'nl' => array(
                'meervoud'  => 'Tools',
                'enkelvoud' => 'Tool',
            ),
            'en' => array(
                'meervoud'  => 'Tools',
                'enkelvoud' => 'Tool',
            ),
            'pt' => array(
                'meervoud'  => 'Ferramentas',
                'enkelvoud' => 'Ferramenta',
            ),
        ),
    );
    $type  = isset( $namen[ $type ] ) ? $type : 'tool';
    return $namen[ $type ][ $taal ] ?? $namen[ $type ]['nl'];
}

/*
 * Incompanycalculator
 */

/**
 * Vaste teksten van de incompanycalculator: scherm, pdf en notitie.
 *
 * Nederlands is de bron (concept, door Stephan te bevestigen). Engels is een
 * concept voor SwS (fase 3); Portugees valt terug op Engels (FL heeft geen
 * calculator). Labelteksten (programma, uitleg per extra, profiel) staan in
 * SFP Beheer, Calculator. Plaatsvervangers: {n}, {t}, {prijs}, {datum},
 * {kenmerk}, {van}, {tot}, {totaal}, {naam}.
 *
 * @param  string $taal nl, en of pt; leeg is de taal van de site.
 * @return array<string, string>
 */
function sfp_calculator_teksten( $taal = '' ) {
    $taal = '' !== $taal ? $taal : sfp_page_config_taal();
    $nl   = array(
        // Algemeen.
        'verder'                   => 'Volgende',
        'terug'                    => 'Vorige',
        'overslaan'                => 'Sla deze vraag over',
        'voortgang'                => 'Vraag {n} van {t}',
        'excl'                     => 'excl. btw',
        'per_groep'                => 'per groep',
        'sluiten'                  => 'Sluiten',
        'uitleg'                   => 'Uitleg',
        'meerdere'                 => 'Meerdere antwoorden mogelijk.',
        'kies_een'                 => 'Kies minstens één antwoord.',
        'vul_in'                   => 'Vul een aantal in.',
        'fout'                     => 'Er ging iets mis. Probeer het opnieuw of neem contact met ons op.',
        'proef'                    => 'Proef',
        'proef_balk'               => 'Proefmodus: alleen beheerders zien de calculator.',
        'ja'                       => 'Ja',
        'nee'                      => 'Nee',
        'inbegrepen'               => 'inbegrepen',
        'gratis'                   => 'gratis',
        'groepen'                  => '{n} groepen',
        'groep'                    => '1 groep',
        'deelnemers_n'             => '{n} deelnemers',
        // Start.
        'lab'                      => 'Incompanytraining',
        'titel'                    => 'Wat kost een training voor jouw team?',
        'intro'                    => 'Beantwoord een paar korte vragen en ontvang de begroting voor een maatwerktraining als pdf, klaar om intern voor te leggen.',
        'aanbod_kop'               => 'Dit kun je hier berekenen',
        'aanbod_1'                 => 'Een training voor je team van 1, 2 of 3 dagen, bij jullie op locatie',
        'aanbod_2'                 => 'Eén of meer groepen van maximaal 8 deelnemers',
        'aanbod_3'                 => 'Extra\'s zoals coaching per deelnemer of een trainingsacteur',
        'aanbod_4'                 => 'Sprekers voorbereiden op jullie eigen evenement',
        'start_knop'               => 'Start',
        'start_duur'               => 'Ongeveer 3 minuten',
        'anders_kop'               => 'Zoek je iets anders?',
        'anders_zin'               => 'Bijvoorbeeld een inspiratiesessie, een korte workshop of een plenaire sessie voor een grote groep? Neem dan direct contact met ons op.',
        'bel'                      => 'Bel {n}',
        'mail'                     => 'Mail {n}',
        // Doel en uitvraag.
        'doel_vraag'               => 'Waarvoor zoek je een begroting?',
        'doel_training'            => 'Een training voor ons team',
        'doel_training_zin'        => 'Eén of meer groepen, 1, 2 of 3 dagen.',
        'doel_evenement'           => 'Sprekers voorbereiden op ons eigen evenement',
        'doel_evenement_zin'       => 'Coaching van sprekers voor een congres, kick-off of symposium.',
        'fase_vraag'               => 'Waar staan jullie nu?',
        'fase_verkennen'           => 'We verkennen de mogelijkheden',
        'fase_verkennen_zin'       => 'We kijken nog wat bij het team past.',
        'fase_intern'              => 'Er is een plan en we zoeken intern akkoord',
        'fase_intern_zin'          => 'Bijvoorbeeld bij een leidinggevende, HR of het MT.',
        'fase_plannen'             => 'We willen starten en zoeken een datum',
        'fase_plannen_zin'         => 'Het gaat nu om de vorm, de planning en de prijs.',
        'fase_procedure'           => 'Het loopt via een inkoopprocedure',
        'fase_procedure_zin'       => 'Bijvoorbeeld een aanbesteding of een vaste offerteprocedure.',
        'criteria_vraag'           => 'Wat zijn de criteria van de uitvraag?',
        'criteria_hulp'            => 'Bijvoorbeeld het onderwerp, de planning en hoe de offertes worden beoordeeld.',
        // Mensen.
        'mensen_vraag'             => 'Hoeveel mensen doen mee?',
        'mensen_aantal'            => 'Aantal deelnemers',
        'mensen_marge'             => 'Nog niet precies bekend? Geef een marge',
        'mensen_precies'           => 'Toch een precies aantal',
        'mensen_van'               => 'Van',
        'mensen_tot'               => 'Tot',
        'mensen_onbekend'          => 'Weet ik nog niet',
        'mensen_groepen'           => 'Dat zijn {n}: {t}.',
        'melding_klein'            => 'Met dit aantal is individuele coaching of de open inschrijving doorgaans voordeliger.',
        'link_coaching'            => 'Individuele coaching',
        'link_open'                => 'Open inschrijving',
        'melding_negen_tien'       => 'Een groep telt bij ons 8 deelnemers. Bij 9 of 10 overleggen we graag hoe we dat aanpakken.',
        'melding_maatwerk'         => 'Vanaf 5 groepen maken we een programma op maat. Je krijgt een richtprijs.',
        'melding_groot'            => 'Een plenaire sessie of een inspiratiesessie voor de hele groep kan ook. Neem daarvoor contact met ons op.',
        'melding_onbekend'         => 'We rekenen met één groep van 8. Je ziet de prijs per groep.',
        'melding_abonnement'       => 'Vanaf 12 coachuren per deelnemer bieden we een abonnement aan. Dat bespreken we graag.',
        'doelgroep_vraag'          => 'Wie doen er mee?',
        'doelgroep_starters'       => 'Starters',
        'doelgroep_ervaren'        => 'Ervaren medewerkers',
        'doelgroep_senioren'       => 'Senioren of specialisten',
        'doelgroep_leidinggevend'  => 'Leidinggevenden',
        'doelgroep_gemengd'        => 'Een gemengde groep',
        'doelgroep_anders'         => 'Anders',
        'doelgroep_anders_vraag'   => 'Wie doen er mee?',
        // Vorm.
        'vorm_vraag'               => 'Hoe lang duurt de training?',
        'vorm_1'                   => '1 dag',
        'vorm_2'                   => '2 dagen',
        'vorm_3'                   => '3 dagen',
        'vorm_kies'                => 'Kies {n}',
        'vorm_totaal'              => 'Voor jullie {n}: {prijs}',
        'punt_dag'                 => 'Een volle trainingsdag',
        'punt_oefenen'             => 'Tijd om te oefenen en het direct toe te passen',
        'punt_begeleiding_keuze'   => 'Persoonlijke begeleiding per deelnemer als keuze',
        'punt_begeleiding_in'      => 'Persoonlijke begeleiding per deelnemer inbegrepen',
        'punt_clinic_gratis'       => 'Presentation Clinic gratis',
        'punt_boek_gratis'         => 'Het boek gratis voor iedere deelnemer',
        'punt_calls'               => 'Een call vooraf en een evaluatiecall',
        'punt_voordelig'           => '{prijs} voordeliger dan drie losse dagen',
        'begeleiding_vraag'        => 'Persoonlijke begeleiding erbij?',
        'begeleiding_zin'          => 'Elke deelnemer krijgt een online intake en een tussentijds gesprek.',
        'begeleiding_ja'           => 'Ja, met persoonlijke begeleiding',
        'begeleiding_ja_zin'       => '+ {prijs} per groep',
        'begeleiding_nee'          => 'Nee, alleen de twee trainingsdagen',
        // Extra's.
        'extras_vraag'             => 'Wil je iets toevoegen aan de training?',
        'extras_al'                => 'Al inbegrepen: {n}.',
        'extras_geen'              => 'Nee, geen extra\'s',
        'extra_coachuren'          => 'Extra coachuren',
        'extra_coachuren_kort'     => 'Persoonlijke coaching na de training, voor wie dat wil.',
        'extra_clinic'             => 'Presentation Clinic',
        'extra_clinic_kort'        => 'Elke deelnemer krijgt feedback op een eigen presentatie, voor en na de training.',
        'extra_boek'               => 'Boek',
        'extra_boek_kort'          => 'Het boek bij de training voor iedere deelnemer.',
        'extra_acteur'             => 'Trainingsacteur',
        'extra_acteur_kort'        => 'Een acteur om lastige situaties echt te oefenen.',
        'extra_terugkom'           => 'Terugkomsessie',
        'extra_terugkom_kort'      => 'Een vervolgsessie per groep, een paar weken na de training.',
        'extra_lotj'               => 'Learning on the job',
        'extra_lotj_kort'          => 'Iemand kijkt mee tijdens het werk en geeft direct feedback.',
        'extra_scan'               => 'Scan',
        'extra_scan_kort'          => 'Een nulmeting per deelnemer of voor het hele team.',
        'coach_n_vraag'            => 'Voor hoeveel deelnemers wil je extra coachuren?',
        'lotj_n_vraag'             => 'Voor hoeveel deelnemers wil je learning on the job?',
        'van_de'                   => 'Van de {n} deelnemers.',
        'uren_vraag'               => 'Hoeveel uur per deelnemer?',
        'uren_optie'               => '{n} uur',
        'uren_optie_meer'          => '12 uur of meer',
        'uren_zin'                 => '{prijs} per deelnemer, {totaal} voor {n}',
        'acteur_vraag'             => 'Hoeveel dagen wil je een trainingsacteur erbij?',
        'acteur_dag'               => '1 dag',
        'acteur_dagen'             => '{n} dagen',
        'acteur_alle'              => 'Alle {n} trainingsdagen',
        'terugkom_vraag'           => 'Welke terugkomsessie past?',
        'terugkom_dagdeel'         => 'Een dagdeel',
        'terugkom_online'          => '2 uur online',
        'scan_vraag'               => 'Welke scan wil je?',
        'scan_individueel'         => 'Per deelnemer',
        'scan_team'                => 'Voor het hele team',
        'prijs_per_groep_totaal'   => '{prijs} per groep, {totaal} in totaal',
        'prijs_pp_totaal'          => '{prijs} per deelnemer, {totaal} in totaal',
        'voordeel_vraag'           => 'Je krijgt groepsvoordeel vanaf de 3e groep. Wat kies je?',
        'voordeel_korting'         => '{prijs} korting per groep',
        'voordeel_coachuren'       => 'Een gratis blok van 4 coachuren per groep',
        // Locatie.
        'locatie_vraag'            => 'Waar vindt de training plaats?',
        'locatie_klant'            => 'Op de eigen locatie',
        'locatie_klant_zin'        => 'Je zorgt zelf voor een ruimte, de trainer komt naar je toe.',
        'locatie_anders'           => 'Op een externe locatie',
        'locatie_anders_zin'       => 'We denken mee over een locatie en wat erbij hoort, zoals lunch.',
        'locatie_extra_vraag'      => 'In welke extra\'s moet de locatie voorzien?',
        'locatie_extra_hulp'       => 'We nemen het mee in een voorstel. In de begroting staat het als "op aanvraag", zonder bedrag.',
        'locatie_extern'           => 'Een trainingsruimte',
        'locatie_lunch'            => 'Lunch',
        'locatie_borrel'           => 'Borrel',
        'locatie_teamdag'          => 'Een teamdag eromheen',
        // Situatie.
        'situatie_vraag'           => 'Wat moet er na de training anders zijn?',
        'situatie_hulp'            => 'In je eigen woorden. Een paar zinnen is genoeg.',
        'waarom_vraag'             => 'Waarom nu?',
        'waarom_nieuwe_rol'        => 'Deelnemers krijgen een nieuwe rol of functie',
        'waarom_groei'             => 'Het team groeit of verandert',
        'waarom_moment'            => 'Er komt een belangrijk moment aan, zoals een pitch of congres',
        'waarom_feedback'          => 'Het kwam naar voren in feedback of ontwikkelgesprekken',
        'waarom_beleid'            => 'Het hoort bij ons opleidingsbeleid',
        'waarom_anders'            => 'Anders',
        'eerder_vraag'             => 'Heeft het team eerder een training op dit onderwerp gehad?',
        'beviel_vraag'             => 'Hoe is die bevallen?',
        'beviel_goed'              => 'Goed',
        'beviel_wisselend'         => 'Wisselend',
        'beviel_slecht'            => 'Niet goed',
        'vorig_vraag'              => 'Wat werkte wel en wat niet?',
        // Intern.
        'beslist_vraag'            => 'Wie beslissen er mee over de training?',
        'beslist_zelf'             => 'Ik beslis zelf',
        'beslist_leidinggevende'   => 'Mijn leidinggevende',
        'beslist_hr'               => 'HR of L&D',
        'beslist_inkoop'           => 'Inkoop',
        'beslist_directie'         => 'Directie of MT',
        'beslist_anders'           => 'Iemand anders',
        'budget_vraag'             => 'Wat is het budget?',
        'budget_hulp'              => 'Zo stemmen we de begroting en het gesprek af op wat er kan.',
        'budget_tot5'              => 'Tot {prijs}',
        'budget_5_10'              => '{van} tot {tot}',
        'budget_10_25'             => '{van} tot {tot}',
        'budget_meer'              => 'Meer dan {prijs}',
        'budget_onbekend'          => 'Nog niet bekend',
        'budget_geen'              => 'Er is nog geen budget',
        'inkoop_vraag'             => 'Heeft jullie inkoop gegevens nodig op de begroting?',
        'inkoop_zin'               => 'Zoals een PO-nummer, kostenplaats, referentie of factuuradres.',
        'inkoop_gegevens_vraag'    => 'Welke gegevens heeft jullie inkoop nodig?',
        'inkoop_gegevens_hulp'     => 'Vul minstens één veld in. Ze komen op de begroting, in het blok Voor inkoop.',
        'inkoop_mis'               => 'Vul minstens één van deze gegevens in.',
        'inkoop_po'                => 'PO-nummer',
        'inkoop_kostenplaats'      => 'Kostenplaats',
        'inkoop_referentie'        => 'Referentie',
        'inkoop_factuuradres'      => 'Factuuradres',
        // Evenement.
        'sprekers_vraag'           => 'Hoeveel sprekers bereiden we voor?',
        'sprekers_aantal'          => 'Aantal sprekers',
        'soort_vraag'              => 'Wat voor voorbereiding zoek je?',
        'soort_keynote'            => 'Een keynote of hoofdspreker',
        'soort_meerdere'           => 'Meerdere sprekers of een programma',
        'soort_pitch'              => 'Pitches',
        'soort_anders'             => 'Iets anders',
        'evenement_prijs'          => '{prijs} per coach per dag. Het aantal coachdagen bepalen we samen.',
        // Gegevens en eindscherm.
        'gegevens_vraag'           => 'Waar mogen we de begroting naartoe sturen?',
        'gegevens_hulp'            => 'Je ontvangt de begroting als pdf. We gebruiken je gegevens alleen om je over deze begroting te mailen.',
        'geen_formulier'           => 'De laatste stap is nog niet ingesteld. Beheerder: kies het formulier in SFP Beheer, Calculator.',
        'bezig'                    => 'Even geduld...',
        'klaar_lab'                => 'Begroting',
        'klaar_kop'                => 'Je begroting staat klaar',
        'klaar_zin'                => 'De pdf met kenmerk {kenmerk} staat binnen een paar minuten in je mailbox.',
        'klaar_voor'               => 'Voor {n}',
        'klaar_wat'                => 'Dit zit erin',
        'klaar_geldig'             => 'Geldig tot {datum}',
        'klaar_stap_kop'           => 'Bespreek het in een adviesgesprek',
        'klaar_stap_zin'           => 'We stemmen het programma af op jullie team en jullie doel. Neem gerust de persoon mee die mee beslist. Daarna ontvang je een voorstel op maat.',
        'klaar_contact'            => 'Je contactpersoon',
        'knop_gesprek'             => 'Plan een adviesgesprek',
        'knop_pdf'                 => 'Bekijk de begroting als pdf',
        'begroting'                => 'Begroting',
        'totaal'                   => 'Totaal',
        'richtprijs'               => 'Richtprijs',
        'bandbreedte'              => 'Bij {van} tot {tot} deelnemers: {prijs}',
        'op_aanvraag'              => 'op aanvraag',
        // Regels van de begroting.
        'regel_vorm_1'             => 'Training van 1 dag',
        'regel_vorm_2'             => 'Training van 2 dagen',
        'regel_vorm_3'             => 'Training van 3 dagen',
        'regel_begeleiding'        => 'Persoonlijke begeleiding tijdens de cursus',
        'regel_coachuren'          => 'Extra coachuren (blokken van 4 uur)',
        'regel_clinic'             => 'Presentation Clinic',
        'regel_boek'               => 'Boek',
        'regel_acteur'             => 'Trainingsacteur (dagen)',
        'regel_terugkom_dagdeel'   => 'Terugkomsessie, dagdeel',
        'regel_terugkom_online'    => 'Terugkomsessie, 2 uur online',
        'regel_lotj'               => 'Learning on the job (blokken van 4 uur)',
        'regel_scan_individueel'   => 'Scan per deelnemer',
        'regel_scan_team'          => 'Teamscan per groep',
        'regel_voordeel_korting'   => 'Groepsvoordeel vanaf de 3e groep',
        'regel_voordeel_coachuren' => 'Groepsvoordeel: blok van 4 coachuren',
        'btw_regel'                => 'Btw {n}%',
        'incl'                     => 'Totaal incl. btw',
        // Pdf.
        'pdf_titel'                => 'Begroting incompanytraining',
        'pdf_kenmerk'              => 'Kenmerk',
        'pdf_datum'                => 'Datum',
        'pdf_geldig'               => 'Geldig tot',
        'pdf_beslisser'            => 'Voor wie beslist',
        'pdf_situatie'             => 'Jullie situatie',
        'pdf_doel'                 => 'Wat er anders moet',
        'pdf_waarom'               => 'Waarom nu',
        'pdf_vorig'                => 'Eerder traject',
        'pdf_programma'            => 'Het programma',
        'pdf_opbouw'               => 'Elk programma is opgebouwd volgens de activatiecurve.',
        'pdf_methode'              => 'Daarbinnen werken we met {n}.',
        'pdf_doelgroep'            => 'Voor deze groep',
        'pdf_contact'              => 'Je contactpersoon',
        'pdf_groepsgrootte'        => 'Groepsgrootte',
        'pdf_groepsgrootte_zin'    => 'Een groep telt bij ons hoogstens 8 deelnemers. Zo krijgt iedereen genoeg tijd om te oefenen en feedback te krijgen.',
        'pdf_inbegrepen'           => 'Inbegrepen',
        'pdf_inbegrepen_lijst'     => "Een call vooraf om het programma af te stemmen\nEen evaluatiecall na afloop",
        'pdf_niet'                 => 'Niet inbegrepen',
        'pdf_niet_lijst'           => 'Een externe locatie, lunch en borrel (standaard bij jullie op locatie)',
        'pdf_locatie'              => 'Locatie',
        'pdf_voorwaarden'          => 'Voorwaarden',
        'pdf_voorwaarden_zin'      => 'Facturatie vooraf. Bij interne inschrijving zijn minimaal 4 aanmeldingen per groep nodig; twee weken vooraf besluiten we samen over doorgaan. Deze begroting is geen offerte: na het gesprek ontvang je een formele offerte.',
        'pdf_voorwaarden_link'     => 'Algemene voorwaarden',
        'pdf_leverancier'          => 'Leveranciersgegevens',
        'pdf_inkoop'               => 'Voor inkoop',
        'pdf_aankondiging'         => 'Wil je de training intern aankondigen? We leveren graag een tekst aan.',
        'pdf_referentie'           => 'Wat een klant zegt',
        'pdf_volgende'             => 'De volgende stap',
        'pdf_volgende_zin'         => 'Plan een adviesgesprek, het liefst met de persoon die mee beslist. Dan stemmen we het programma af en ontvang je een formele offerte.',
        'pdf_maatwerk'             => 'Dit is een richtprijs. Het exacte bedrag bepalen we samen.',
        'pdf_klaar'                => 'Je begroting wordt gemaakt. Deze pagina ververst vanzelf.',
        'pdf_verlopen'             => 'Deze begroting is niet meer geldig. Maak een nieuwe begroting of neem contact met ons op.',
        'pdf_onbekend'             => 'Deze begroting bestaat niet.',
        'pdf_bestand'              => 'Begroting incompany',
        'pdf_pagina'               => 'Pagina',
        'pdf_van'                  => 'van',
        'pdf_uitvraag'             => 'Inkoopprocedure',
        'pdf_fase'                 => 'Fase',
        'pdf_beslist'              => 'Beslissen mee',
        'pdf_budget'               => 'Budget',
        // Blad (vanaf 3.45.0): opbouw als de pdf van de zelftest.
        'verdeling'                => 'Verdeling: {n}.',
        'pdf_kop_org'              => '{org},',
        'pdf_kop'                  => 'Zo kan jullie traject eruitzien',
        'pdf_kort'                 => 'In het kort',
        'pdf_gratis'               => '{n} (gratis)',
        'erin_begeleiding'         => 'Persoonlijke begeleiding',
        'erin_coachuren'           => 'Extra coachuren',
        'erin_clinic'              => 'Presentation Clinic',
        'erin_boek'                => 'Het boek voor iedereen',
        'erin_acteur'              => 'Trainingsacteur',
        'erin_terugkom_dagdeel'    => 'Terugkomsessie',
        'erin_terugkom_online'     => 'Terugkomsessie online',
        'erin_lotj'                => 'Learning on the job',
        'erin_scan_individueel'    => 'Scan per deelnemer',
        'erin_scan_team'           => 'Teamscan',
        'erin_calls'               => 'Call vooraf en evaluatiecall',
        'pdf_kop_evenement'        => 'Zo bereiden we jullie sprekers voor',
        'pdf_kernzin'              => 'Een traject van {vorm} voor {wie} in {groepen}.',
        'pdf_kernzin_een'          => 'Een traject van {vorm} voor {wie}.',
        'pdf_kernzin_evenement'    => 'Coaching voor {n} sprekers op jullie eigen evenement.',
        'pdf_wie_marge'            => '{van} tot {tot} deelnemers',
        'pdf_wie_onbekend'         => 'jullie team',
        'pdf_incl_kort'            => '{prijs} inclusief btw',
        'pdf_erin'                 => 'Dit zit erin',
        'pdf_h_doel'               => 'Wat jullie willen bereiken',
        'pdf_doel_zin'             => 'Dit gaven jullie aan. Hier beginnen we in het adviesgesprek.',
        'pdf_h_programma'          => 'Het programma',
        'pdf_programma_zin'        => 'Een eerste opzet. In het adviesgesprek stemmen we hem af op jullie doel.',
        'pdf_dag'                  => 'Dag {n}',
        'pdf_groepen_kop'          => 'De groepen',
        'pdf_groep_n'              => 'Groep {n}',
        'pdf_h_begroting'          => 'De begroting',
        'pdf_begroting_zin'        => 'Alle bedragen zijn exclusief btw. Onderaan staat het totaal inclusief btw.',
        'pdf_h_intern'             => 'Zo leg je het intern voor',
        'pdf_intern_zin'           => 'Een begroting is een begin. Zo neem je de mensen mee die meebeslissen.',
        'pdf_stap_1'               => 'Deel deze begroting met wie meebeslist.',
        'pdf_stap_2'               => 'Plan samen een adviesgesprek. We stemmen het programma af op jullie team en jullie doel.',
        'pdf_stap_3'               => 'Daarna ontvang je een voorstel op maat.',
        'pdf_aangegeven'           => 'Wat jullie aangaven',
        'pdf_h_volgende'           => 'De volgende stap',
        'pdf_volgende_kop'         => 'Bespreek het in een adviesgesprek',
        'pdf_volgende_tekst'       => 'We stemmen het programma af op jullie team en jullie doel. Neem gerust de persoon mee die mee beslist.',
        'pdf_scan'                 => 'Scan de code voor een adviesgesprek',
        'pdf_of_klik'              => 'of klik hier',
        'pdf_h_inkoop'             => 'Voor inkoop',
        'pdf_inkoop_zin'           => 'Onze gegevens en de gegevens die jullie opgaven, voor de registratie van een nieuwe leverancier.',
        'pdf_jullie'               => 'Jullie gegevens',
        'pdf_voor'                 => 'Voor',
        'pdf_partner'              => '{label} is partner van School for Professionals.',
        'pdf_bewijs'               => '{label} is partner van School for Professionals: {feiten}.',
        'pdf_bewijs_sfp'           => 'School for Professionals: {feiten}.',
        'pdf_en'                   => ' en ',
        'pdf_totaal_zin'           => 'Exclusief btw. Geldig tot {datum}.',
        'pdf_feiten_norm'          => "Netwerkbreed 4,9 op Google\n2.500 deelnemers getraind",
        'pdf_referenties'          => 'Referenties op aanvraag.',
        'pdf_cijfers'              => 'In cijfers',
        'pdf_lev_juridische_naam'  => 'Juridische naam',
        'pdf_lev_rechtsvorm'       => 'Rechtsvorm',
        'pdf_lev_kvk'              => 'KvK-nummer',
        'pdf_lev_btw'              => 'Btw-nummer',
        'pdf_lev_iban'             => 'IBAN',
        'pdf_lev_adres'            => 'Adres',
        'pdf_organisatie'          => 'Organisatie',
        'pdf_afdeling'             => 'Afdeling',
        'pdf_aantal'               => 'Aantal',
        'pdf_prijs'                => 'Prijs',
        'pdf_bedrag'               => 'Bedrag',
        'pdf_omschrijving'         => 'Omschrijving',
        'ingebed_kop'              => 'Wat kost een training voor jouw team?',
        'ingebed_zin'              => 'Vul in hoeveel mensen meedoen en bereken in 3 minuten je begroting.',
        'ingebed_knop'             => 'Bereken je training',
    );
    if ( 'nl' === $taal ) {
        return $nl;
    }
    $en = array(
        'verder'                   => 'Next',
        'terug'                    => 'Back',
        'overslaan'                => 'Skip this question',
        'voortgang'                => 'Question {n} of {t}',
        'excl'                     => 'excl. VAT',
        'per_groep'                => 'per group',
        'sluiten'                  => 'Close',
        'uitleg'                   => 'Explanation',
        'meerdere'                 => 'More than one answer possible.',
        'kies_een'                 => 'Choose at least one answer.',
        'vul_in'                   => 'Enter a number.',
        'fout'                     => 'Something went wrong. Please try again or contact us.',
        'proef'                    => 'Test',
        'proef_balk'               => 'Test mode: only admins see the calculator.',
        'ja'                       => 'Yes',
        'nee'                      => 'No',
        'inbegrepen'               => 'included',
        'gratis'                   => 'free',
        'groepen'                  => '{n} groups',
        'groep'                    => '1 group',
        'deelnemers_n'             => '{n} participants',
        'lab'                      => 'In-company training',
        'titel'                    => 'What does a training for your team cost?',
        'intro'                    => 'Answer a few short questions and receive the budget for a tailored training as a PDF, ready to share internally.',
        'aanbod_kop'               => 'What you can calculate here',
        'aanbod_1'                 => 'A training for your team of 1, 2 or 3 days, at your premises',
        'aanbod_2'                 => 'One or more groups of up to 8 participants',
        'aanbod_3'                 => 'Extras such as coaching per participant or a training actor',
        'aanbod_4'                 => 'Preparing speakers for your own event',
        'start_knop'               => 'Start',
        'start_duur'               => 'About 3 minutes',
        'anders_kop'               => 'Looking for something else?',
        'anders_zin'               => 'Such as an inspiration session, a short workshop or a plenary session for a large group? Please contact us directly.',
        'bel'                      => 'Call {n}',
        'mail'                     => 'Email {n}',
        'doel_vraag'               => 'What do you need a budget for?',
        'doel_training'            => 'A training for our team',
        'doel_training_zin'        => 'One or more groups, 1, 2 or 3 days.',
        'doel_evenement'           => 'Preparing speakers for our own event',
        'doel_evenement_zin'       => 'Speaker coaching for a conference, kick-off or symposium.',
        'fase_vraag'               => 'Where are you now?',
        'fase_verkennen'           => 'We are exploring the options',
        'fase_verkennen_zin'       => 'We are still looking at what suits the team.',
        'fase_intern'              => 'There is a plan and we need internal approval',
        'fase_intern_zin'          => 'For example from a manager, HR or the management team.',
        'fase_plannen'             => 'We want to start and are looking for a date',
        'fase_plannen_zin'         => 'Now it is about the format, the planning and the price.',
        'fase_procedure'           => 'It runs through a procurement procedure',
        'fase_procedure_zin'       => 'For example a tender or a fixed proposal procedure.',
        'criteria_vraag'           => 'What are the criteria of the tender?',
        'criteria_hulp'            => 'For example the topic, the planning and how proposals are assessed.',
        'mensen_vraag'             => 'How many people will take part?',
        'mensen_aantal'            => 'Number of participants',
        'mensen_marge'             => 'Not sure yet? Give a range',
        'mensen_precies'           => 'An exact number after all',
        'mensen_van'               => 'From',
        'mensen_tot'               => 'To',
        'mensen_onbekend'          => 'I don\'t know yet',
        'mensen_groepen'           => 'That is {n}: {t}.',
        'melding_klein'            => 'With this number, individual coaching or an open course is usually better value.',
        'link_coaching'            => 'Individual coaching',
        'link_open'                => 'Open course',
        'melding_negen_tien'       => 'A group has 8 participants. With 9 or 10 we would like to discuss how to approach it.',
        'melding_maatwerk'         => 'From 5 groups we design a tailored programme. You receive an indicative price.',
        'melding_groot'            => 'A plenary or inspiration session for the whole group is also possible. Please contact us.',
        'melding_onbekend'         => 'We calculate with one group of 8. You see the price per group.',
        'melding_abonnement'       => 'From 12 coaching hours per participant we offer a subscription. We are happy to discuss it.',
        'doelgroep_vraag'          => 'Who will take part?',
        'doelgroep_starters'       => 'Starters',
        'doelgroep_ervaren'        => 'Experienced staff',
        'doelgroep_senioren'       => 'Seniors or specialists',
        'doelgroep_leidinggevend'  => 'Managers',
        'doelgroep_gemengd'        => 'A mixed group',
        'doelgroep_anders'         => 'Other',
        'doelgroep_anders_vraag'   => 'Who will take part?',
        'vorm_vraag'               => 'How long is the training?',
        'vorm_1'                   => '1 day',
        'vorm_2'                   => '2 days',
        'vorm_3'                   => '3 days',
        'vorm_kies'                => 'Choose {n}',
        'vorm_totaal'              => 'For your {n}: {prijs}',
        'punt_dag'                 => 'A full training day',
        'punt_oefenen'             => 'Time to practise and apply it straight away',
        'punt_begeleiding_keuze'   => 'Personal guidance per participant as an option',
        'punt_begeleiding_in'      => 'Personal guidance per participant included',
        'punt_clinic_gratis'       => 'Presentation Clinic free',
        'punt_boek_gratis'         => 'The book free for every participant',
        'punt_calls'               => 'A call beforehand and an evaluation call',
        'punt_voordelig'           => '{prijs} less than three separate days',
        'begeleiding_vraag'        => 'Add personal guidance?',
        'begeleiding_zin'          => 'Every participant gets an online intake and an interim meeting.',
        'begeleiding_ja'           => 'Yes, with personal guidance',
        'begeleiding_ja_zin'       => '+ {prijs} per group',
        'begeleiding_nee'          => 'No, just the two training days',
        'extras_vraag'             => 'Would you like to add anything to the training?',
        'extras_al'                => 'Already included: {n}.',
        'extras_geen'              => 'No extras',
        'extra_coachuren'          => 'Extra coaching hours',
        'extra_coachuren_kort'     => 'Personal coaching after the training, for those who want it.',
        'extra_clinic'             => 'Presentation Clinic',
        'extra_clinic_kort'        => 'Every participant gets feedback on a presentation of their own, before and after the training.',
        'extra_boek'               => 'Book',
        'extra_boek_kort'          => 'The book that goes with the training, for every participant.',
        'extra_acteur'             => 'Training actor',
        'extra_acteur_kort'        => 'An actor to practise difficult situations for real.',
        'extra_terugkom'           => 'Follow-up session',
        'extra_terugkom_kort'      => 'A follow-up session per group, a few weeks after the training.',
        'extra_lotj'               => 'Learning on the job',
        'extra_lotj_kort'          => 'Someone observes at work and gives feedback on the spot.',
        'extra_scan'               => 'Scan',
        'extra_scan_kort'          => 'A baseline measurement per participant or for the whole team.',
        'coach_n_vraag'            => 'For how many participants would you like extra coaching hours?',
        'lotj_n_vraag'             => 'For how many participants would you like learning on the job?',
        'van_de'                   => 'Out of {n} participants.',
        'uren_vraag'               => 'How many hours per participant?',
        'uren_optie'               => '{n} hours',
        'uren_optie_meer'          => '12 hours or more',
        'uren_zin'                 => '{prijs} per participant, {totaal} for {n}',
        'acteur_vraag'             => 'How many days would you like a training actor?',
        'acteur_dag'               => '1 day',
        'acteur_dagen'             => '{n} days',
        'acteur_alle'              => 'All {n} training days',
        'terugkom_vraag'           => 'Which follow-up session fits?',
        'terugkom_dagdeel'         => 'Half a day',
        'terugkom_online'          => '2 hours online',
        'scan_vraag'               => 'Which scan would you like?',
        'scan_individueel'         => 'Per participant',
        'scan_team'                => 'For the whole team',
        'prijs_per_groep_totaal'   => '{prijs} per group, {totaal} in total',
        'prijs_pp_totaal'          => '{prijs} per participant, {totaal} in total',
        'voordeel_vraag'           => 'You get a group benefit from the 3rd group. What do you choose?',
        'voordeel_korting'         => '{prijs} discount per group',
        'voordeel_coachuren'       => 'A free block of 4 coaching hours per group',
        'locatie_vraag'            => 'Where will the training take place?',
        'locatie_klant'            => 'At our own location',
        'locatie_klant_zin'        => 'You provide a room, the trainer comes to you.',
        'locatie_anders'           => 'At an external venue',
        'locatie_anders_zin'       => 'We help find a venue and what goes with it, such as lunch.',
        'locatie_extra_vraag'      => 'What should the venue provide?',
        'locatie_extra_hulp'       => 'We include it in a proposal. The budget lists it as "on request", without an amount.',
        'locatie_extern'           => 'A training room',
        'locatie_lunch'            => 'Lunch',
        'locatie_borrel'           => 'Drinks',
        'locatie_teamdag'          => 'A team day around it',
        'situatie_vraag'           => 'What should be different after the training?',
        'situatie_hulp'            => 'In your own words. A few sentences is enough.',
        'waarom_vraag'             => 'Why now?',
        'waarom_nieuwe_rol'        => 'Participants are taking on a new role or position',
        'waarom_groei'             => 'The team is growing or changing',
        'waarom_moment'            => 'An important moment is coming up, such as a pitch or conference',
        'waarom_feedback'          => 'It came up in feedback or development reviews',
        'waarom_beleid'            => 'It is part of our learning policy',
        'waarom_anders'            => 'Other',
        'eerder_vraag'             => 'Has the team had training on this topic before?',
        'beviel_vraag'             => 'How did it go?',
        'beviel_goed'              => 'Well',
        'beviel_wisselend'         => 'Mixed',
        'beviel_slecht'            => 'Not well',
        'vorig_vraag'              => 'What worked and what did not?',
        'beslist_vraag'            => 'Who else decides on the training?',
        'beslist_zelf'             => 'I decide myself',
        'beslist_leidinggevende'   => 'My manager',
        'beslist_hr'               => 'HR or L&D',
        'beslist_inkoop'           => 'Procurement',
        'beslist_directie'         => 'Board or management team',
        'beslist_anders'           => 'Someone else',
        'budget_vraag'             => 'What is the budget?',
        'budget_hulp'              => 'So we can match the budget and the conversation to what is possible.',
        'budget_tot5'              => 'Up to {prijs}',
        'budget_5_10'              => '{van} to {tot}',
        'budget_10_25'             => '{van} to {tot}',
        'budget_meer'              => 'More than {prijs}',
        'budget_onbekend'          => 'Not known yet',
        'budget_geen'              => 'There is no budget yet',
        'inkoop_vraag'             => 'Does your procurement need details on the budget?',
        'inkoop_zin'               => 'Such as a PO number, cost centre, reference or invoice address.',
        'inkoop_gegevens_vraag'    => 'Which details does your procurement need?',
        'inkoop_gegevens_hulp'     => 'Fill in at least one field. They appear on the budget, under For procurement.',
        'inkoop_mis'               => 'Fill in at least one of these details.',
        'inkoop_po'                => 'PO number',
        'inkoop_kostenplaats'      => 'Cost centre',
        'inkoop_referentie'        => 'Reference',
        'inkoop_factuuradres'      => 'Invoice address',
        'sprekers_vraag'           => 'How many speakers do we prepare?',
        'sprekers_aantal'          => 'Number of speakers',
        'soort_vraag'              => 'What kind of preparation are you looking for?',
        'soort_keynote'            => 'A keynote or main speaker',
        'soort_meerdere'           => 'Several speakers or a programme',
        'soort_pitch'              => 'Pitches',
        'soort_anders'             => 'Something else',
        'evenement_prijs'          => '{prijs} per coach per day. We decide the number of coaching days together.',
        'gegevens_vraag'           => 'Where can we send the budget?',
        'gegevens_hulp'            => 'You receive the budget as a PDF. We only use your details to email you about this budget.',
        'geen_formulier'           => 'The last step is not set up yet. Admin: choose the form in SFP Beheer, Calculator.',
        'bezig'                    => 'One moment...',
        'klaar_lab'                => 'Budget',
        'klaar_kop'                => 'Your budget is ready',
        'klaar_zin'                => 'The PDF with reference {kenmerk} will be in your inbox within a few minutes.',
        'klaar_voor'               => 'For {n}',
        'klaar_wat'                => 'What is included',
        'klaar_geldig'             => 'Valid until {datum}',
        'klaar_stap_kop'           => 'Discuss it in an advisory call',
        'klaar_stap_zin'           => 'We tune the programme to your team and your goal. Feel free to bring the person who decides with you. Afterwards you receive a tailored proposal.',
        'klaar_contact'            => 'Your contact',
        'knop_gesprek'             => 'Book an advisory call',
        'knop_pdf'                 => 'View the budget as pdf',
        'begroting'                => 'Budget',
        'totaal'                   => 'Total',
        'richtprijs'               => 'Indicative price',
        'bandbreedte'              => 'With {van} to {tot} participants: {prijs}',
        'op_aanvraag'              => 'on request',
        'regel_vorm_1'             => '1-day training',
        'regel_vorm_2'             => '2-day training',
        'regel_vorm_3'             => '3-day training',
        'regel_begeleiding'        => 'Personal guidance during the course',
        'regel_coachuren'          => 'Extra coaching hours (blocks of 4 hours)',
        'regel_clinic'             => 'Presentation Clinic',
        'regel_boek'               => 'Book',
        'regel_acteur'             => 'Training actor (days)',
        'regel_terugkom_dagdeel'   => 'Follow-up session, half day',
        'regel_terugkom_online'    => 'Follow-up session, 2 hours online',
        'regel_lotj'               => 'Learning on the job (blocks of 4 hours)',
        'regel_scan_individueel'   => 'Scan per participant',
        'regel_scan_team'          => 'Team scan per group',
        'regel_voordeel_korting'   => 'Group benefit from the 3rd group',
        'regel_voordeel_coachuren' => 'Group benefit: block of 4 coaching hours',
        'btw_regel'                => 'VAT {n}%',
        'incl'                     => 'Total incl. VAT',
        'pdf_titel'                => 'Budget in-company training',
        'pdf_kenmerk'              => 'Reference',
        'pdf_datum'                => 'Date',
        'pdf_geldig'               => 'Valid until',
        'pdf_beslisser'            => 'For the decision maker',
        'pdf_situatie'             => 'Your situation',
        'pdf_doel'                 => 'What should change',
        'pdf_waarom'               => 'Why now',
        'pdf_vorig'                => 'Previous programme',
        'pdf_programma'            => 'The programme',
        'pdf_opbouw'               => 'Every programme is built on the activation curve.',
        'pdf_methode'              => 'Within it we work with {n}.',
        'pdf_doelgroep'            => 'For this group',
        'pdf_contact'              => 'Your contact',
        'pdf_groepsgrootte'        => 'Group size',
        'pdf_groepsgrootte_zin'    => 'A group has at most 8 participants, so everyone has enough time to practise and receive feedback.',
        'pdf_inbegrepen'           => 'Included',
        'pdf_inbegrepen_lijst'     => "A call beforehand to tune the programme\nAn evaluation call afterwards",
        'pdf_niet'                 => 'Not included',
        'pdf_niet_lijst'           => 'An external venue, lunch and drinks (by default at your premises)',
        'pdf_locatie'              => 'Venue',
        'pdf_voorwaarden'          => 'Terms',
        'pdf_voorwaarden_zin'      => 'Invoiced in advance. For internal registration at least 4 sign-ups per group are needed; two weeks beforehand we decide together whether it goes ahead. This budget is not a proposal: after our conversation you receive a formal proposal.',
        'pdf_voorwaarden_link'     => 'Terms and conditions',
        'pdf_leverancier'          => 'Supplier details',
        'pdf_inkoop'               => 'For procurement',
        'pdf_aankondiging'         => 'Would you like to announce the training internally? We are happy to provide a text.',
        'pdf_referentie'           => 'What a client says',
        'pdf_volgende'             => 'Next step',
        'pdf_volgende_zin'         => 'Book an advisory call, ideally with the person who decides as well. We tune the programme and you receive a formal proposal.',
        'pdf_maatwerk'             => 'This is an indicative price. We decide the exact amount together.',
        'pdf_klaar'                => 'Your budget is being prepared. This page refreshes automatically.',
        'pdf_verlopen'             => 'This budget is no longer valid. Create a new budget or contact us.',
        'pdf_onbekend'             => 'This budget does not exist.',
        'pdf_bestand'              => 'Budget in-company',
        'pdf_pagina'               => 'Page',
        'pdf_van'                  => 'of',
        'pdf_uitvraag'             => 'Procurement procedure',
        'pdf_fase'                 => 'Stage',
        'pdf_beslist'              => 'Also deciding',
        'pdf_budget'               => 'Budget',
        // Sheet (from 3.45.0).
        'verdeling'                => 'Split: {n}.',
        'pdf_kop_org'              => '{org},',
        'pdf_kop'                  => 'This is how your programme could look',
        'pdf_kort'                 => 'At a glance',
        'pdf_gratis'               => '{n} (free)',
        'erin_begeleiding'         => 'Personal guidance',
        'erin_coachuren'           => 'Extra coaching hours',
        'erin_clinic'              => 'Presentation Clinic',
        'erin_boek'                => 'The book for everyone',
        'erin_acteur'              => 'Training actor',
        'erin_terugkom_dagdeel'    => 'Follow-up session',
        'erin_terugkom_online'     => 'Online follow-up session',
        'erin_lotj'                => 'Learning on the job',
        'erin_scan_individueel'    => 'Scan per participant',
        'erin_scan_team'           => 'Team scan',
        'erin_calls'               => 'Intake and evaluation call',
        'pdf_kop_evenement'        => 'How we prepare your speakers',
        'pdf_kernzin'              => 'A programme of {vorm} for {wie} in {groepen}.',
        'pdf_kernzin_een'          => 'A programme of {vorm} for {wie}.',
        'pdf_kernzin_evenement'    => 'Coaching for {n} speakers at your own event.',
        'pdf_wie_marge'            => '{van} to {tot} participants',
        'pdf_wie_onbekend'         => 'your team',
        'pdf_incl_kort'            => '{prijs} including VAT',
        'pdf_erin'                 => 'What is included',
        'pdf_h_doel'               => 'What you want to achieve',
        'pdf_doel_zin'             => 'This is what you told us. It is where the advisory call starts.',
        'pdf_h_programma'          => 'The programme',
        'pdf_programma_zin'        => 'A first outline. In the advisory call we tailor it to your goal.',
        'pdf_dag'                  => 'Day {n}',
        'pdf_groepen_kop'          => 'The groups',
        'pdf_groep_n'              => 'Group {n}',
        'pdf_h_begroting'          => 'The budget',
        'pdf_begroting_zin'        => 'All amounts exclude VAT. The total including VAT is at the bottom.',
        'pdf_h_intern'             => 'How to present it internally',
        'pdf_intern_zin'           => 'A budget is a start. This is how you involve the people who decide with you.',
        'pdf_stap_1'               => 'Share this budget with everyone who decides with you.',
        'pdf_stap_2'               => 'Book an advisory call together. We tailor the programme to your team and your goal.',
        'pdf_stap_3'               => 'You then receive a tailored proposal.',
        'pdf_aangegeven'           => 'What you told us',
        'pdf_h_volgende'           => 'The next step',
        'pdf_volgende_kop'         => 'Discuss it in an advisory call',
        'pdf_volgende_tekst'       => 'We tailor the programme to your team and your goal. Feel free to bring the person who decides with you.',
        'pdf_scan'                 => 'Scan the code for an advisory call',
        'pdf_of_klik'              => 'or click here',
        'pdf_h_inkoop'             => 'For procurement',
        'pdf_inkoop_zin'           => 'Our details and the details you gave us, for registering a new supplier.',
        'pdf_jullie'               => 'Your details',
        'pdf_voor'                 => 'For',
        'pdf_partner'              => '{label} is a partner of School for Professionals.',
        'pdf_bewijs'               => '{label} is a partner of School for Professionals: {feiten}.',
        'pdf_bewijs_sfp'           => 'School for Professionals: {feiten}.',
        'pdf_en'                   => ' and ',
        'pdf_totaal_zin'           => 'Excluding VAT. Valid until {datum}.',
        'pdf_feiten_norm'          => "4.9 on Google across our network\n2,500 participants trained",
        'pdf_referenties'          => 'References available on request.',
        'pdf_cijfers'              => 'In numbers',
        'pdf_lev_juridische_naam'  => 'Legal name',
        'pdf_lev_rechtsvorm'       => 'Legal form',
        'pdf_lev_kvk'              => 'Chamber of Commerce number',
        'pdf_lev_btw'              => 'VAT number',
        'pdf_lev_iban'             => 'IBAN',
        'pdf_lev_adres'            => 'Address',
        'pdf_organisatie'          => 'Organisation',
        'pdf_afdeling'             => 'Department',
        'pdf_aantal'               => 'Qty',
        'pdf_prijs'                => 'Price',
        'pdf_bedrag'               => 'Amount',
        'pdf_omschrijving'         => 'Description',
        'ingebed_kop'              => 'What does a training for your team cost?',
        'ingebed_zin'              => 'Enter how many people take part and calculate your budget in 3 minutes.',
        'ingebed_knop'             => 'Calculate your training',
    );
    return array_merge( $nl, $en );
}

/**
 * Schermsamenvatting op de Nederlandstalige incompanydetailpagina's.
 * Dezelfde twee groepen en twee dagen als op de afgebeelde tablet.
 *
 * @return string[]
 */
function sfp_page_config_detail_voorbeeldteksten() {
    return array(
        'titel'       => 'Voorbeeldbegroting',
        'groep'       => '2 dagen · 12 deelnemers · 2 groepen',
        'training'    => 'Training van 2 dagen',
        'begeleiding' => 'Persoonlijke begeleiding',
        'totaal'      => 'Totaal excl. btw',
        'open'        => 'Open de calculator. Voorbeeldbegroting voor 12 deelnemers in 2 groepen. Training van 2 dagen %1$s, persoonlijke begeleiding %2$s. Totaal %3$s exclusief btw.',
    );
}

/**
 * De Nederlandse contactpagina’s delen deze introductie. SwS gebruikt alleen de knop.
 * De andere contactteksten komen uit de bestaande blokken.
 *
 * @param string $merk Nederlands opleidingsmerk of SwS.
 * @return array
 */
function sfp_page_config_contact_zinnen( $merk ) {
    if ( 'sws' === $merk ) {
        return array( 'knop' => 'Book a free call' );
    }
    $opleiding = array(
        'dps' => 'presentatie&shy;training',
        'dga' => 'gespreks&shy;training',
        'cvd' => 'didactische training',
        'dst' => 'schrijf&shy;training',
    );
    return array(
        'knop'      => 'Plan een gratis gesprek',
        'locatie'   => 'Waar vind je ons?',
        'vraag'     => '<p class="vraag">Welke ' . $opleiding[ $merk ] . ' past <span class="sfp-contact-samen">bij jou of je team?</span></p>'
            . '<p>Stephan helpt je kiezen in een <span class="sfp-contact-samen">online gesprek van 30&nbsp;minuten.</span></p>',
        'keuze'     => '<p>Heb je een vraag of wil je een <span class="sfp-contact-samen">vrijblijvende offerte?</span> <span class="sfp-contact-samen">Vul het <a href="#bericht">contact&shy;formulier</a> in</span> of mail naar <span class="sfp-contact-samen">',
        'formulier' => '<p class="wp-block-paragraph">Vertel ons kort wat je wilt bereiken. <span class="sfp-contact-samen">Op werkdagen reageren we binnen 24&nbsp;uur.</span></p>',
        'regel'     => 'Bel %1$s of mail %2$s',
    );
}
