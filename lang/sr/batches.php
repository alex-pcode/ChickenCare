<?php

return [
    'page' => [
        'title' => 'Grupe jata',
        'create_title' => 'Dodaj novu grupu',
    ],
    'actions' => [
        'add_batch' => 'Dodaj grupu',
        'back_to_batches' => 'Nazad na grupe',
    ],
    'hero' => [
        'image_alt' => 'Ilustracija grupe jata',
        'title' => 'Upravljajte grupama jata',
        'title_short' => 'Grupe jata',
        'detail' => 'Grupišite ptice u grupe da pratite broj, status nošenja i istoriju na jednom mestu.',
        'detail_short' => 'Pratite broj, status nošenja i istoriju.',
    ],
    'filters' => [
        'label' => 'Filtriraj grupe',
        'active' => 'Aktivne',
        'archived' => 'Arhivirane',
        'all' => 'Sve',
    ],
    'table' => [
        'empty_title' => 'Još nema grupa',
        'empty_description' => 'Počnite organizaciju jata dodavanjem prve grupe',
        'empty_action' => 'Dodaj prvu grupu',
        'hint' => '💡 Kliknite na bilo koji red da vidite detalje, sastav i vremensku liniju.',
        'status' => [
            'laying' => 'Nosi',
            'not_laying' => 'Ne nosi',
        ],
        'not_set' => 'Nije postavljeno',
        'edit_laying_date' => 'Izmeni datum nošenja',
        'aria' => [
            'view_details' => 'Prikaži detalje za :batch',
            'edit_laying_date' => 'Izmeni datum nošenja za :batch',
        ],
        'columns' => [
            'batch_name' => 'Naziv grupe',
            'current_count' => 'Trenutni broj',
            'status' => 'Status',
            'initial_count' => 'Početni broj',
            'acquisition_date' => 'Nabavljeno',
            'source' => 'Izvor',
            'laying_since' => 'Nosi od',
        ],
    ],
    'events' => [
        'acquired' => 'Nabavljeno :count ptica iz :source',
        'acquired_expense' => 'Kupovina serije „:name" (:count ptica iz :source)',
    ],
    'messages' => [
        'created' => 'Grupa je uspešno kreirana.',
        'updated' => 'Grupa je uspešno ažurirana.',
        'archived' => 'Grupa je uspešno arhivirana.',
        'composition_updated' => 'Sastav grupe je ažuriran.',
        'laying_date_set' => 'Datum nošenja je postavljen.',
        'laying_date_cleared' => 'Datum nošenja je uklonjen.',
        'event_added' => 'Događaj je uspešno dodat.',
        'event_added_timeline' => 'Događaj je dodat na vremensku liniju',
        'event_updated' => 'Događaj je uspešno ažuriran.',
        'event_deleted' => 'Događaj je uspešno obrisan.',
        'loss_logged' => 'Gubitak je uspešno evidentiran',
        'loss_updated' => 'Gubitak je ažuriran',
        'death_added' => 'Evidencija uginuće je uspešno dodata.',
        'death_updated' => 'Evidencija uginuće je uspešno ažurirana.',
        'death_deleted' => 'Evidencija uginuće je uspešno obrisana.',
    ],
    'age' => [
        'chick' => 'Pilence (0-8 nedelja)',
        'juvenile' => 'Mlada živina (8-18 nedelja)',
        'adult' => 'Odrasla živina (18+ nedelja)',
    ],
];
