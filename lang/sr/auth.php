<?php

return [
    'failed' => 'Ovi podaci za prijavu se ne poklapaju sa našom evidencijom.',
    'password' => 'Uneta lozinka nije ispravna.',
    'throttle' => 'Previše pokušaja prijave. Pokušajte ponovo za :seconds sekundi.',
    'guest' => [
        'default_title' => 'Dobro došli',
    ],
    'fields' => [
        'name' => 'Ime',
        'email' => 'E-pošta',
        'password' => 'Lozinka',
        'password_confirmation' => 'Potvrdite lozinku',
    ],
    'pages' => [
        'login' => [
            'title' => 'Dobrodošli nazad',
            'remember' => 'Zapamti me',
            'forgot_password' => 'Zaboravili ste lozinku?',
            'submit' => 'Prijavite se',
        ],
        'register' => [
            'title' => 'Napravite nalog',
            'already_registered' => 'Već ste registrovani?',
            'submit' => 'Registrujte se',
        ],
        'forgot_password' => [
            'title' => 'Zaboravljena lozinka',
            'description' => 'Zaboravili ste lozinku? Nema problema. Pošaljite nam svoju adresu e-pošte i poslaćemo vam link za resetovanje lozinke kako biste mogli da odaberete novu.',
            'submit' => 'Pošalji link za resetovanje lozinke',
        ],
        'reset_password' => [
            'title' => 'Resetuj lozinku',
            'submit' => 'Resetuj lozinku',
        ],
        'confirm_password' => [
            'title' => 'Potvrdite lozinku',
            'description' => 'Ovo je zaštićeni deo aplikacije. Potvrdite lozinku pre nego što nastavite.',
            'submit' => 'Potvrdi',
        ],
        'verify_email' => [
            'title' => 'Verifikujte e-poštu',
            'description' => 'Hvala na registraciji! Pre nego što počnete, potvrdite adresu e-pošte klikom na link koji smo upravo poslali. Ako niste dobili poruku, rado ćemo poslati novu.',
            'status' => 'Novi link za verifikaciju je poslat na adresu e-pošte koju ste naveli prilikom registracije.',
            'resend' => 'Pošalji ponovo verifikacioni imejl',
            'logout' => 'Odjavite se',
        ],
    ],
    'social' => [
        'aria_label' => 'Opcije prijave putem društvenih mreža',
        'continue_with' => 'Nastavite putem :provider',
        'sign_up_with' => 'Registrujte se putem :provider',
        'or_continue_with_email' => 'ili nastavite e-postom',
        'or_sign_up_with_email' => 'ili se registrujte e-postom',
        'providers' => [
            'google' => 'Google',
            'facebook' => 'Facebook',
        ],
        'password_replaced' => 'Prijavljeni ste putem :provider. Ova adresa e-pošte ranije nije bila potvrđena, pa je stara lozinka uklonjena. Ako želite ponovo da koristite lozinku, resetujte je sa stranice za prijavu.',
        'errors' => [
            'not_configured' => 'Prijava preko :provider još nije podešena.',
            'unable_to_authenticate' => 'Nije moguće potvrditi identitet preko :provider. Pokušajte ponovo.',
            'email_missing' => ':provider nije vratio adresu e-pošte. Registrujte se putem e-pošte i lozinke.',
        ],
    ],
];
