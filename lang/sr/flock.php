<?php

return [
    'page' => [
        'title' => 'Profil jata',
    ],
    'hero' => [
        'image_alt' => 'Kokoške na farmi',
        'status' => [
            'no_recount_title' => 'Prebrojavanje nije evidentirano',
            'no_recount_short' => 'Nema prebrojavanja',
            'no_recount_detail' => 'Obavite periodično prebrojavanje ptica kako biste proverili da li neka nedostaje ili je povređena.',
            'no_recount_expected' => 'Trebalo bi da imate :count pilića.',
            'up_to_date_title' => 'Broj ptica je ažuriran',
            'up_to_date_short' => ':count ptica prebrojano',
            'up_to_date_detail' => 'Prebrojano :count :birds dana :date.',
            'due_soon_title' => 'Vreme je za prebrojavanje',
            'due_soon_short' => 'Prebrojavanje uskoro',
            'due_soon_detail' => 'Poslednje prebrojavanje je bilo :ago. Razmislite o novom prebrojavanju.',
            'overdue_title' => 'Prebrojavanje je zakasnelo',
            'overdue_short' => 'Kasni prebrojavanje',
            'overdue_detail' => 'Poslednje prebrojavanje je bilo :date. Stanje jata se možda promenilo.',
            'bird' => 'ptica',
            'birds' => 'ptica',
        ],
        'comparison' => [
            'title' => 'Broj ptica',
            'recount_label' => 'Poslednje prebrojavanje',
            'system_label' => 'Sistemski broj',
        ],
    ],
    'sections' => [
        'add_event' => 'Dodaj novi događaj',
        'timeline' => 'Vremenska linija događaja',
    ],
    'overview' => [
        'manage_batches' => 'Upravljaj grupama',
        'cards' => [
            'laying' => 'Nosi',
            'not_laying' => 'Ne nose',
            'brooding' => 'Kvocaju',
            'roosters' => 'Petlovi',
            'chicks' => 'Pilići',
        ],
        'labels' => [
            'laying_batches' => '{1} :count grupa nosi|[2,4] :count grupe nose|[5,*] :count grupa nose',
            'not_laying_batches' => '{1} :count grupa|[2,4] :count grupe|[5,*] :count grupa',
            'brooding_hens' => '{1} :count kvočka|[2,4] :count kvočke|[5,*] :count kvočaka',
            'rooster_batches' => '{1} :count grupa|[2,4] :count grupe|[5,*] :count grupa',
            'chick_batches' => '{1} :count grupa|[2,4] :count grupe|[5,*] :count grupa',
        ],
    ],
    'form' => [
        'fields' => [
            'type' => 'Tip događaja',
            'date' => 'Datum',
            'affected_birds' => 'Broj ptica',
            'description' => 'Opis',
            'notes' => 'Dodatne napomene',
        ],
        'placeholders' => [
            'affected_birds' => 'Opcionalno',
            'description' => 'Šta se dogodilo?',
            'notes' => 'Opcione napomene...',
        ],
        'submit' => [
            'create' => 'Dodaj događaj',
            'edit' => 'Ažuriraj događaj',
            'cancel' => 'Otkaži izmenu',
        ],
        'types' => [
            'acquisition' => '🐔 Nabavljene su nove ptice',
            'laying_start' => '🥚 Počele su da nose',
            'broody' => '🪺 Kvocanje',
            'hatching' => '🐥 Izlegla su se jaja',
            'recount' => '🔢 Periodično prebrojavanje',
            'other' => '📝 Drugi događaj',
        ],
    ],
    'timeline' => [
        'empty_title' => 'Još nema evidentiranih događaja',
        'empty_description' => 'Dodajte prvi događaj iznad da biste počeli da pratite vremensku liniju svog jata!',
        'types' => [
            'acquisition' => 'Nabavljene su nove ptice',
            'laying_start' => 'Počele su da nose',
            'broody' => 'Kvocanje',
            'hatching' => 'Izlegla su se jaja',
            'recount' => 'Periodično prebrojavanje',
            'other' => 'Drugi događaj',
        ],
        'affected_birds' => '{1} :count ptica zahvaćena|[2,4] :count ptice zahvaćene|[5,*] :count ptica zahvaćeno',
        'actions' => [
            'edit' => 'Izmeni',
            'edit_aria_label' => 'Izmeni događaj: :description',
            'delete_aria_label' => 'Obriši događaj: :description',
            'delete_confirm' => 'Ukloniti ovaj događaj?',
        ],
    ],
    'messages' => [
        'profile_updated' => 'Profil jata je ažuriran.',
        'event_added' => 'Događaj je dodat.',
        'event_updated' => 'Događaj je ažuriran.',
        'event_removed' => 'Događaj je uklonjen.',
    ],
];
