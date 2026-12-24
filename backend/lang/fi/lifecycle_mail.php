<?php

// M6-S20: service e-mails to parents (LifecycleEmailComposer). Keys equal in all 15 locales. No prices, no offers.
// The subject follows the pet's name (»Luna: …«) or stands alone.

return [
    'ends_label' => 'Kokeiluviikko päättyy',
    'days_label' => 'Päivät, jolloin lapsesi huolehti lemmikistä',
    'opt_out' => 'Älkää lähettäkö enää muistutuksia',
    'trial_ending' => [
        'subject' => 'ilmainen viikko päättyy pian',
        'first' => 'Lapsesi ilmainen viikko lemmikin kanssa on melkein ohi. Nyt on hyvä hetki katsoa yhdessä, miten se sujui.',
        'second' => 'Kun viikko päättyy, lemmikki nukahtaa eikä sille voi tapahtua mitään pahaa. Ensimmäisen viikon raportti odottaa PetPrep-sovelluksessa.',
    ],
    'trial_ended' => [
        'subject' => 'ilmainen viikko on päättynyt',
        'first' => 'Ilmainen viikko on päättynyt. Lemmikki nukkuu turvassa eikä tarvitse nukkuessaan hoitoa.',
        'second' => 'Viikon raportti odottaa PetPrep-sovelluksessa. Käy se läpi lapsesi kanssa: mikä oli helppoa, mikä vaikeaa ja kuka muisti lemmikin aamulla? Siellä päätät myös, jatkatteko.',
    ],
    'child_inactive' => [
        'subject' => 'kukaan ei ole huolehtinut lemmikistä 24 tuntiin',
        'first' => 'Yksikään lapsi ei ole huolehtinut lemmikistä 24 tuntiin.',
        'second' => 'Jos sama jatkuu, lemmikki joutuu pian virtuaaliseen eläinkotiin ja haaste päättyy. Muistuta lastasi avaamaan sovellus. Jos olette matkalla tai lapsi on sairas, laita tauko päälle sovelluksen vanhempien osiossa.',
    ],
    'certificate' => [
        'subject' => 'haaste on suoritettu, todistus on valmis',
        'first' => 'Haaste on suoritettu, ja lapsesi on ansainnut vastuullisuustodistuksen. Onnittelut teille molemmille!',
        'second' => 'Avaa PetPrep-sovellus, kirjoita nimet ja tallenna tai tulosta todistus. Siellä on myös raportti ja hoitopisteet.',
    ],
    'report' => [
        'subject' => 'haaste on päättynyt, raportti on valmis',
        'first' => 'Haaste on päättynyt. Tällä kertaa se ei vielä riittänyt todistukseen, mutta raportti näyttää selvästi, mikä sujui hyvin ja mikä ei.',
        'second' => 'Avaa raportti PetPrep-sovelluksessa ja käy se läpi lapsesi kanssa. Se on hyvä pohja keskustelulle oikeasta lemmikistä.',
    ],
    'game_over' => [
        'subject' => 'lemmikki on joutunut virtuaaliseen eläinkotiin',
        'first' => 'Lemmikki on joutunut virtuaaliseen eläinkotiin, koska se oli liian kauan ilman välttämätöntä hoitoa. Haaste on päättynyt.',
        'second' => 'Yhdellekään oikealle eläimelle ei käynyt mitään, ja PetPrep on olemassa juuri siksi, että tämä selviää nyt. Raportti odottaa sovelluksessa; juttele lapsesi kanssa rauhassa siitä, mitä tapahtui.',
    ],
    // The page behind the opt-out link.
    'page' => [
        'title' => 'Sähköpostimuistutukset',
        'text' => 'Lähetämme lyhyitä viestejä lapsesi lemmikistä: kun ilmainen viikko päättyy, kun kukaan ei huolehdi lemmikistä ja kun haaste on suoritettu.',
        'turn_off' => 'Poista muistutukset käytöstä',
        'off_title' => 'Muistutukset ovat pois käytöstä',
        'off_text' => 'Emme lähetä sinulle enää näitä viestejä. Saat edelleen koodit tilillesi kirjautumiseen.',
        'turn_on' => 'Ota uudelleen käyttöön',
    ],
];
