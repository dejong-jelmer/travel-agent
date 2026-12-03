<script setup>
import { computed } from 'vue';

const props = defineProps({
    contact: Object,
    newsletterRetentionMonths: {
        type: Number,
        default: 3,
    },
    bookingRetentionYears: {
        type: Number,
        default: 7,
    },
    specialRequestsRetentionDays: {
        type: Number,
        default: 7,
    },
    tripRequestsRetentionYears: {
        type: Number,
        default: 1,
    },
    privacy: {
        type: Object,
        default: { version: null, updated: null }
    }
});

const retentionLabel = computed(() =>
    props.newsletterRetentionMonths === 1
        ? '1 maand'
        : `${props.newsletterRetentionMonths} maanden`
);

const specialRequestsRetentionLabel = computed(() =>
    props.specialRequestsRetentionDays === 1
        ? '1 dag'
        : `${props.specialRequestsRetentionDays} dagen`
);
</script>
<template>
    <Layout :showContact="false">
        <section class="section">
            <article>
                <div class="max-w-4xl mx-auto py-12 tablet:py-24 px-4 sm:px-6 lg:px-8">
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <!-- Header -->
                        <header class="bg-brand-primary text-white px-6 py-8">
                            <h1 class="text-3xl font-bold mb-2">Privacyverklaring</h1>
                            <p class="text-sm text-white/70">Versie: {{ props.privacy.version }} | Laatste update: {{
                                props.privacy.updated }}
                            </p>
                        </header>

                        <!-- Content -->
                        <div class="px-6 py-8">
                            <!-- Introduction -->
                            <div class="mb-8">
                                <p class="text-brand-text/80 leading-relaxed">
                                    Bij het boeken van een reis, het plannen van een gesprek, het sturen van een bericht
                                    of inschrijven voor de nieuwsbrief verzamelt Omdat We Reizen persoonsgegevens. Met
                                    deze gegevens wordt zorgvuldig omgegaan. Voor gegevensverwerking en -opslag gebruikt
                                    Omdat We Reizen diensten die voldoen aan de AVG en waarmee een verwerkersovereenkomst
                                    (DPA) is gesloten. De uitzonderingen zijn Google Meet, dat voor videogesprekken wordt
                                    gebruikt, en de berichtendienst die je zelf kiest als je een bericht stuurt via
                                    WhatsApp, Signal of sms (zie punt 3). In deze privacyverklaring lees je welke gegevens worden
                                    verzameld, waarom, hoe daarmee wordt omgegaan en wat jouw rechten zijn.
                                </p>
                            </div>

                            <!-- Section 1 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    1. Wie is Omdat We Reizen?
                                </h2>
                                <p class="text-brand-text/80 leading-relaxed mb-4">
                                    Deze privacyverklaring is van toepassing op de reisorganisatie Omdat We Reizen,
                                    gevestigd op {{ contact.fullAddress }}, ingeschreven bij de Kamer van Koophandel
                                    onder nummer {{ contact.kvk }}.
                                </p>
                                <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                    <p class="text-brand-text font-medium mb-2">Voor vragen over privacy kun je contact
                                        opnemen via:</p>
                                    <p>E-mail: <a class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline email-field"
                                            href="#" v-html="contact.mail.display"></a></p>
                                </div>
                            </section>

                            <!-- Section 2 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    2. Welke gegevens verzamelt Omdat We Reizen en waarom?
                                </h2>

                                <!-- Subsection A -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">A. Contactformulier</h3>
                                    <p class="text-brand-text/80 mb-3">Wanneer je het contactformulier gebruikt,
                                        verzamelt Omdat We Reizen:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>Naam</li>
                                        <li>E-mailadres</li>
                                        <li>Telefoonnummer (optioneel)</li>
                                        <li>Berichtinhoud</li>
                                    </ul>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om je vraag of
                                            opmerking te kunnen beantwoorden.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong>
                                            gerechtvaardigd belang (klantcontact).</p>
                                    </div>
                                </div>

                                <!-- Subsection B -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">B. Aanmelding voor
                                        nieuwsbrief</h3>
                                    <p class="text-brand-text/80 mb-3">Bij aanmelding voor de nieuwsbrief vraagt Omdat We Reizen:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80">
                                        <li>E-mailadres</li>
                                        <li>Naam (optioneel)</li>
                                    </ul>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om je periodiek
                                            informatie te sturen.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong> toestemming.
                                            Je kunt je altijd uitschrijven via de link onderaan elke e-mail.</p>
                                    </div>
                                </div>

                                <!-- Subsection C -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">C. Reisaanvraag</h3>
                                    <p class="text-brand-text/80 mb-3">Wanneer je een reisaanvraag indient via het aanvraagformulier, verzamelt Omdat We Reizen:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>Naam</li>
                                        <li>E-mailadres</li>
                                        <li>Telefoonnummer (optioneel)</li>
                                        <li>Gewenste reisperiode - maand, jaar en eventuele toelichting (optioneel)</li>
                                        <li>Aantal reizigers (optioneel)</li>
                                        <li>Vertrekstation (optioneel)</li>
                                        <li>Aanvullende opmerkingen (optioneel)</li>
                                    </ul>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om je aanvraag op te volgen en een reisvoorstel op maat te kunnen maken.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong> gerechtvaardigd belang (opvolging van een vrijwillig ingediende aanvraag).</p>
                                    </div>
                                </div>

                                <!-- Subsection D -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">D. Boeken van een reis</h3>
                                    <p class="text-brand-text/80 mb-3">Wanneer je een reis boekt, verwerkt Omdat We Reizen:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>Volledige naam (voornamen en achternaam)</li>
                                        <li>Geboortedatum</li>
                                        <li>Adresgegevens (straat, huisnummer, woonplaats, postcode)</li>
                                        <li>Telefoonnummer</li>
                                        <li>E-mailadres</li>
                                        <li>Nationaliteit (om te beoordelen of aanvullende reisdocumenten of visa
                                            vereist zijn)</li>
                                        <li>Reisgegevens en reisschema met datum van vertrek</li>
                                        <li>Eventuele opmerkingen, dieetwensen of medische bijzonderheden (optioneel)
                                        </li>
                                    </ul>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om jouw reis
                                            correct te kunnen organiseren en uitvoeren.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong> uitvoering van
                                            de overeenkomst. Voor dieetwensen en medische bijzonderheden wordt bij het
                                            boekingsproces afzonderlijk om jouw uitdrukkelijke toestemming gevraagd (AVG
                                            art. 9 lid 2a).</p>
                                    </div>
                                </div>

                                <!-- Subsection E -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">E. Een gesprek plannen</h3>
                                    <p class="text-brand-text/80 mb-3">Wanneer je via 'Plan een gesprek' (onder 'Stel
                                        een vraag') een kennismakingsgesprek inplant, verwerkt Omdat We Reizen via
                                        Calendly:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>Naam</li>
                                        <li>E-mailadres</li>
                                        <li>Gekozen datum en tijd</li>
                                        <li>Opmerking (optioneel)</li>
                                        <li>Telefoonnummer (alleen als je liever wordt gebeld)</li>
                                    </ul>
                                    <p class="text-brand-text/80 mb-3">Calendly is gevestigd in de Verenigde Staten en
                                        is gecertificeerd onder het EU-VS Data Privacy Framework. Het gesprek zelf vindt
                                        plaats via Google Meet. Daarvoor ontvang je een uitnodiging op het e-mailadres
                                        dat je
                                        opgeeft. Hoe Google met je gegevens omgaat, lees je onder punt 3.</p>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om het gesprek te
                                            plannen en te voeren.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong>
                                            gerechtvaardigd belang (opvolging van een vrijwillig ingepland gesprek).</p>
                                    </div>
                                </div>

                                <!-- Subsection F -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">F. Een bericht sturen via
                                        WhatsApp, Signal of sms</h3>
                                    <p class="text-brand-text/80 mb-3">Wanneer je via 'Stel een vraag' kiest voor
                                        WhatsApp, Signal of sms, opent die app op je eigen apparaat. Stuur je een bericht,
                                        dan ontvangt Omdat We Reizen:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>Telefoonnummer</li>
                                        <li>Naam en profielfoto, voor zover je die in de app hebt ingesteld</li>
                                        <li>Berichtinhoud, met datum en tijd</li>
                                    </ul>
                                    <p class="text-brand-text/80 mb-3">Bij WhatsApp en sms staat de naam van de reis al
                                        in je bericht als je vanaf een reispagina begint; je kunt die tekst aanpassen of
                                        weghalen voordat je verstuurt. De website zelf slaat niets op van je keuze of je
                                        bericht. Welke gegevens de app of je telecomaanbieder verwerkt, lees je onder
                                        punt 3. Wil je dat liever niet, gebruik dan het contactformulier of e-mail.</p>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om je vraag te
                                            kunnen beantwoorden.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong>
                                            gerechtvaardigd belang (klantcontact).</p>
                                    </div>
                                </div>

                                <!-- Subsection G -->
                                <div class="mb-6">
                                    <h3 class="text-xl font-semibold text-brand-text mb-3">G. Bezoekersstatistieken</h3>
                                    <p class="text-brand-text/80 mb-3">Om te zien hoe de website wordt gebruikt, telt
                                        Omdat We Reizen bezoeken met Umami. Umami draait op de eigen server van Omdat We
                                        Reizen; er gaan geen gegevens naar andere partijen. Bij
                                        een bezoek worden vastgelegd:</p>
                                    <ul class="list-disc pl-6 mb-4 text-brand-text/80 space-y-1">
                                        <li>De bezochte pagina's en de pagina waar je vandaan kwam</li>
                                        <li>Browser, besturingssysteem, type apparaat, schermgrootte en taal</li>
                                        <li>Het land van waaruit je de site bezoekt</li>
                                    </ul>
                                    <p class="text-brand-text/80 mb-3">Umami plaatst geen cookies en slaat je IP-adres
                                        niet op. Het IP-adres wordt alleen gebruikt om het land te bepalen en om bezoeken
                                        te tellen met een anonieme code, die regelmatig wordt vernieuwd. Zo zijn de
                                        statistieken niet tot jou als persoon te herleiden.</p>
                                    <div class="bg-brand-secondary p-3 rounded">
                                        <p class="text-sm text-brand-text/80"><strong>Doel:</strong> om de website te
                                            verbeteren.</p>
                                        <p class="text-sm text-brand-text/80"><strong>Grondslag:</strong>
                                            gerechtvaardigd belang (inzicht in het gebruik van de website).</p>
                                    </div>
                                </div>
                            </section>

                            <!-- Section 3 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    3. Met wie deelt Omdat We Reizen je gegevens?
                                </h2>
                                <p class="text-brand-text/80 leading-relaxed mb-4">
                                    Omdat We Reizen deelt je persoonsgegevens alleen wanneer dat noodzakelijk is voor de
                                    uitvoering van de dienstverlening. Dit gebeurt met:
                                </p>
                                <ul class="list-disc pl-6 text-brand-text/80 space-y-2 mb-6">
                                    <li>
                                        <strong>Reisdienstverleners</strong> - zoals vervoerders en accommodaties, voor
                                        zover nodig om jouw reis uit te voeren.
                                    </li>
                                    <li>
                                        <strong>STO Garant</strong> - het garantiefonds waarmee Omdat We Reizen wettelijk verplicht samenwerkt.
                                    </li>
                                    <li>
                                        <strong>Hosting- en serverpartijen</strong> - voor het veilig opslaan en
                                        beschikbaar
                                        houden van de website en boekingsomgeving.
                                    </li>
                                    <li>
                                        <strong>E-maildienstverlener</strong> - voor het verzenden van
                                        boekingsbevestigingen
                                        en nieuwsbrieven.
                                    </li>
                                    <li>
                                        <strong>Domeinnaamregistrar</strong> - voor het beheer van de domeinnaam en het e-maildomein van Omdat We Reizen.
                                    </li>
                                    <li>
                                        <strong>Planningsdienst</strong> - voor het inplannen van gesprekken.
                                    </li>
                                    <li>
                                        <strong>Berichtendiensten</strong> - WhatsApp, Signal of je telecomaanbieder,
                                        alleen als je zelf kiest om op die manier een bericht te sturen.
                                    </li>
                                </ul>

                                <p class="text-brand-text/80 leading-relaxed mb-4">
                                    Reisdienstverleners, STO Garant en de berichtendiensten verwerken je gegevens onder eigen verantwoordelijkheid. Met de partijen
                                    in onderstaand overzicht heeft Omdat We Reizen een verwerkersovereenkomst (DPA) gesloten.
                                </p>

                                <!-- Verwerkersoverzicht -->
                                <div class="overflow-x-auto rounded-lg border border-brand-primary/20">
                                    <table class="min-w-full text-sm text-left text-brand-text">
                                        <thead class="bg-brand-primary text-white text-xs uppercase tracking-wider">
                                            <tr>
                                                <th class="px-4 py-3">Partij</th>
                                                <th class="px-4 py-3">Vestiging</th>
                                                <th class="px-4 py-3">Doel</th>
                                                <th class="px-4 py-3">Privacybeleid</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-brand-primary/10">
                                            <tr class="bg-brand-secondary/50 hover:bg-brand-secondary">
                                                <td class="px-4 py-3 font-medium">Hetzner Online GmbH</td>
                                                <td class="px-4 py-3">Duitsland</td>
                                                <td class="px-4 py-3">Hosting website, boekingsomgeving en bezoekersstatistieken</td>
                                                <td class="px-4 py-3">
                                                    <a href="https://hetzner.com/legal/privacy-policy" target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">
                                                        Bekijken
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr class="hover:bg-brand-secondary">
                                                <td class="px-4 py-3 font-medium">Laravel Forge</td>
                                                <td class="px-4 py-3">Verenigde Staten</td>
                                                <td class="px-4 py-3">Serverbeheer en -configuratie</td>
                                                <td class="px-4 py-3">
                                                    <a href="https://laravel.com/legal/privacy" target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">
                                                        Bekijken
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr class="bg-brand-secondary/50 hover:bg-brand-secondary">
                                                <td class="px-4 py-3 font-medium">Mailjet (Sinch)</td>
                                                <td class="px-4 py-3">Frankrijk (EU)</td>
                                                <td class="px-4 py-3">Verzenden van e-mails en nieuwsbrieven</td>
                                                <td class="px-4 py-3">
                                                    <a href="https://www.mailjet.com/legal/privacy-policy/"
                                                        target="_blank" rel="noopener noreferrer"
                                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">
                                                        Bekijken
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr class="hover:bg-brand-secondary">
                                                <td class="px-4 py-3 font-medium">TransIP B.V.</td>
                                                <td class="px-4 py-3">Nederland</td>
                                                <td class="px-4 py-3">Domeinnaam- en e-maildomeinbeheer</td>
                                                <td class="px-4 py-3">
                                                    <a href="https://www.transip.nl/legal-and-security/privacy-policy/"
                                                        target="_blank" rel="noopener noreferrer"
                                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">
                                                        Bekijken
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr class="bg-brand-secondary/50 hover:bg-brand-secondary">
                                                <td class="px-4 py-3 font-medium">Calendly LLC</td>
                                                <td class="px-4 py-3">Verenigde Staten</td>
                                                <td class="px-4 py-3">Inplannen van gesprekken</td>
                                                <td class="px-4 py-3">
                                                    <a href="https://calendly.com/legal/privacy-notice"
                                                        target="_blank" rel="noopener noreferrer"
                                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">
                                                        Bekijken
                                                    </a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Google Meet: no processor, so not in the overview above -->
                                <div class="mt-6 bg-brand-secondary/50 p-4 rounded-lg">
                                    <p class="font-medium text-brand-text mb-2">Videogesprekken via Google Meet</p>
                                    <p class="text-brand-text/80 leading-relaxed">
                                        Een gepland gesprek vindt plaats via Google Meet. Omdat We Reizen heeft geen
                                        verwerkersovereenkomst met Google. Google verwerkt de gegevens die daarbij nodig
                                        zijn,
                                        zoals je naam, je e-mailadres en gegevens over het gesprek, onder eigen
                                        verantwoordelijkheid en volgens het
                                        <a href="https://policies.google.com/privacy" target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">privacybeleid
                                            van Google</a>.
                                    </p>
                                </div>

                                <!-- Messaging services: no processors either, so not in the overview above -->
                                <div class="mt-4 bg-brand-secondary/50 p-4 rounded-lg">
                                    <p class="font-medium text-brand-text mb-2">Berichten via WhatsApp, Signal of sms</p>
                                    <p class="text-brand-text/80 leading-relaxed">
                                        Stuur je een bericht via WhatsApp, Signal of sms, dan gebruik je een dienst die je
                                        zelf kiest. Omdat We Reizen heeft met deze diensten geen
                                        verwerkersovereenkomst. Zij verwerken je gegevens onder eigen
                                        verantwoordelijkheid:
                                    </p>
                                    <ul class="list-disc pl-6 mt-2 text-brand-text/80 space-y-1">
                                        <li>
                                            <strong>WhatsApp</strong> (WhatsApp Ireland Ltd., onderdeel van Meta) -
                                            berichten zijn end-to-end versleuteld; WhatsApp verwerkt wel gegevens over
                                            het gebruik, zoals wie met wie contact heeft. Zie het
                                            <a href="https://www.whatsapp.com/legal/privacy-policy-eea" target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">privacybeleid
                                                van WhatsApp</a>.
                                        </li>
                                        <li>
                                            <strong>Signal</strong> (Signal Technology Foundation, Verenigde Staten) -
                                            berichten zijn end-to-end versleuteld en Signal bewaart zo min mogelijk
                                            gegevens. Zie het
                                            <a href="https://signal.org/legal/#privacy-policy" target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">privacybeleid
                                                van Signal</a>.
                                        </li>
                                        <li>
                                            <strong>Sms</strong> - een sms gaat via je eigen telecomaanbieder en die van
                                            Omdat We Reizen, en is niet end-to-end versleuteld.
                                        </li>
                                    </ul>
                                </div>
                            </section>

                            <!-- Section 4 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    4. Hoe lang bewaart Omdat We Reizen jouw gegevens?
                                </h2>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Contactformulier:</p>
                                        <p class="text-brand-text/80">max. {{ tripRequestsRetentionYears }} jaar na afhandeling</p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Nieuwsbriefgegevens:</p>
                                        <p class="text-brand-text/80">tot uitschrijving; na uitschrijving worden
                                            gegevens
                                            binnen {{ retentionLabel }} verwijderd</p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Reisaanvragen:</p>
                                        <p class="text-brand-text/80">max. {{ tripRequestsRetentionYears }} jaar na afhandeling.</p>
                                        <p class="text-brand-text/80 mt-2">Tenzij je aanvraag leidt tot een boeking, dan geldt de wettelijke bewaarplicht van {{ bookingRetentionYears }} jaar.</p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Boekingsgegevens:</p>
                                        <p class="text-brand-text/80">{{ bookingRetentionYears }} jaar op basis van de
                                            wettelijke bewaarplicht
                                            voor administratie. Na deze termijn worden persoonsgegevens geanonimiseerd.
                                        </p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Medische/dieetgegevens:</p>
                                        <p class="text-brand-text/80">binnen {{ specialRequestsRetentionLabel }} na
                                            afloop van de reis verwijderd</p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Geplande gesprekken:</p>
                                        <p class="text-brand-text/80">max. {{ tripRequestsRetentionYears }} jaar na het
                                            gesprek</p>
                                    </div>
                                    <div class="bg-brand-secondary/50 p-4 rounded-lg">
                                        <p class="font-medium text-brand-text">Berichten via WhatsApp, Signal of sms:</p>
                                        <p class="text-brand-text/80">max. {{ tripRequestsRetentionYears }} jaar na
                                            afhandeling; daarna verwijdert Omdat We Reizen het gesprek en je contactgegevens
                                            van de telefoon</p>
                                    </div>
                                </div>
                            </section>

                            <!-- Section 5 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    5. Jouw rechten
                                </h2>
                                <p class="text-brand-text/80 mb-4">Je hebt het recht om:</p>
                                <ul class="list-disc pl-6 text-brand-text/80 space-y-2 mb-4">
                                    <li>Inzage te krijgen in jouw gegevens</li>
                                    <li>Gegevens te laten corrigeren of verwijderen</li>
                                    <li>Bezwaar te maken tegen verwerking</li>
                                    <li>Verwerking te beperken</li>
                                    <li>Gegevens over te dragen (dataportabiliteit)</li>
                                    <li>Toestemming in te trekken (voor nieuwsbrief)</li>
                                </ul>
                                <div class="bg-brand-accent/10 border-l-4 border-brand-accent p-4 rounded-r-lg">
                                    <p class="text-brand-text/80">
                                        Je kunt deze rechten uitoefenen door contact op te nemen via
                                        <a class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline email-field"
                                            href="#" v-html="contact.mail.display"></a>.
                                        Omdat We Reizen reageert binnen 30 dagen.
                                    </p>
                                </div>
                            </section>

                            <!-- Section 6 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    6. Beveiliging van jouw gegevens
                                </h2>
                                <p class="text-brand-text/80 leading-relaxed mb-4">
                                    Omdat We Reizen neemt passende technische en organisatorische maatregelen om je
                                    persoonsgegevens
                                    te beschermen tegen verlies of ongeoorloofde toegang. Voorbeelden:
                                </p>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div class="flex items-start space-x-3">
                                        <div class="w-2 h-2 bg-brand-subtle rounded-full mt-2 flex-shrink-0"></div>
                                        <div>
                                            <p class="font-medium text-brand-text">Versleutelde verbinding (SSL)</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="w-2 h-2 bg-brand-subtle rounded-full mt-2 flex-shrink-0"></div>
                                        <div>
                                            <p class="font-medium text-brand-text">Twee-factor-authenticatie (2FA)</p>
                                            <p class="text-sm text-brand-text/60">voor extra beveiliging van accounts en
                                                systemen</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="w-2 h-2 bg-brand-subtle rounded-full mt-2 flex-shrink-0"></div>
                                        <div>
                                            <p class="font-medium text-brand-text">Beveiligde opslag</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3">
                                        <div class="w-2 h-2 bg-brand-subtle rounded-full mt-2 flex-shrink-0"></div>
                                        <div>
                                            <p class="font-medium text-brand-text">Beperkte toegang tot gegevens</p>
                                            <p class="text-sm text-brand-text/60">alleen de eigenaar van Omdat We Reizen heeft toegang tot persoonsgegevens</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start space-x-3 md:col-span-2">
                                        <div class="w-2 h-2 bg-brand-subtle rounded-full mt-2 flex-shrink-0"></div>
                                        <div>
                                            <p class="font-medium text-brand-text">Betrouwbare samenwerkingen</p>
                                            <p class="text-sm text-brand-text/60">Omdat We Reizen kiest externe partijen met zorg en deelt niet meer gegevens met hen dan nodig is</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Section 7 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    7. Cookies
                                </h2>
                                <div class="bg-brand-secondary border-l-4 border-brand-subtle p-4 rounded-r-lg">
                                    <ul class="list-disc text-brand-text/80 pl-4 leading-relaxed mb-2">
                                        <li>
                                            Deze website gebruikt alleen functionele cookies, die nodig zijn om de site
                                            goed te laten werken:
                                            <ul class="list-disc pl-6 mt-1 space-y-1">
                                                <li><strong>Sessiecookie</strong> - onthoudt je sessie tijdens het
                                                    bezoek (bijv. boekingsstatus).</li>
                                                <li><strong>CSRF-cookie</strong> - beschermt formulieren tegen
                                                    kwaadaardige verzoeken van buitenaf.</li>
                                                <li><strong>Cookie-voorkeur</strong> - onthoudt je cookiekeuze.</li>
                                            </ul>
                                        </li>
                                        <li class="mt-2">
                                            Omdat We Reizen gebruikt <strong>geen</strong> analytische cookies en/of
                                            tracking cookies
                                            van derden. De bezoekersstatistieken (zie punt 2G) werken zonder cookies.
                                        </li>
                                        <li class="mt-2">
                                            Kies je onder 'Stel een vraag' voor 'Plan een gesprek', dan opent de agenda
                                            van Calendly. Pas dan
                                            plaatst Calendly zijn eigen cookies. Voor cookies die niet noodzakelijk zijn
                                            vraagt Calendly zelf om je toestemming. Lees meer in de
                                            <a href="https://calendly.com/legal/privacy-notice" target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">privacyverklaring
                                                van Calendly</a>.
                                        </li>
                                        <li class="mt-2">
                                            De links naar WhatsApp, Signal, Instagram en LinkedIn zijn gewone links: de
                                            website laadt niets van deze diensten en plaatst geen cookies voor hen. Pas
                                            als je erop klikt, kom je bij die dienst en gelden zijn eigen privacy- en
                                            cookiebeleid.
                                        </li>
                                    </ul>
                                </div>
                            </section>

                            <!-- Section 8 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    8. Klachten?
                                </h2>
                                <p class="text-brand-text/80 leading-relaxed">
                                    Als je vindt dat Omdat We Reizen niet correct omgaat met jouw gegevens, kun je een
                                    klacht
                                    indienen bij de Autoriteit Persoonsgegevens via
                                    <a href="https://autoriteitpersoonsgegevens.nl" target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-blue-500 hover:text-blue-800 visited:text-pink-900 underline">autoriteitpersoonsgegevens.nl</a>.
                                </p>
                            </section>

                            <!-- Section 9 -->
                            <section class="mb-8">
                                <h2
                                    class="text-2xl font-bold text-brand-text mb-4 border-b-2 border-brand-primary/20 pb-2">
                                    9. Wijzigingen
                                </h2>
                                <p class="text-brand-text/80 leading-relaxed">
                                    Omdat We Reizen kan deze privacyverklaring van tijd tot tijd aanpassen en adviseert
                                    je om deze verklaring regelmatig te raadplegen. Bij ingrijpende wijzigingen wordt
                                    dit duidelijk gecommuniceerd.
                                </p>
                            </section>

                            <!-- Footer -->
                            <footer class="border-t border-brand-primary/10 pt-6 mt-8">
                                <p class="text-sm text-brand-text/50 text-center">
                                    <strong>Laatste update:</strong> {{ privacy.updated }}
                                </p>
                            </footer>
                        </div>
                    </div>
                </div>
            </article>
        </section>
    </Layout>
</template>
