<?php

/*
 * Deutsche Fehlermeldungen für Formulareingaben.
 * Eigene Übersetzung der Laravel-Standardtexte (häufig genutzte Regeln).
 */

return [
    'accepted' => ':Attribute muss akzeptiert werden.',
    'after' => ':Attribute muss ein Datum nach dem :date sein.',
    'after_or_equal' => ':Attribute muss ein Datum am oder nach dem :date sein.',
    'alpha' => ':Attribute darf nur Buchstaben enthalten.',
    'alpha_dash' => ':Attribute darf nur Buchstaben, Ziffern, Binde- und Unterstriche enthalten.',
    'alpha_num' => ':Attribute darf nur Buchstaben und Ziffern enthalten.',
    'array' => ':Attribute muss eine Liste sein.',
    'before' => ':Attribute muss ein Datum vor dem :date sein.',
    'before_or_equal' => ':Attribute muss ein Datum am oder vor dem :date sein.',
    'between' => [
        'array' => ':Attribute muss zwischen :min und :max Einträge haben.',
        'file' => ':Attribute muss zwischen :min und :max Kilobyte groß sein.',
        'numeric' => ':Attribute muss zwischen :min und :max liegen.',
        'string' => ':Attribute muss zwischen :min und :max Zeichen lang sein.',
    ],
    'boolean' => ':Attribute muss ja oder nein sein.',
    'confirmed' => 'Die Wiederholung von :attribute stimmt nicht überein.',
    'date' => ':Attribute ist kein gültiges Datum.',
    'date_format' => ':Attribute entspricht nicht dem Format :format.',
    'decimal' => ':Attribute muss :decimal Nachkommastellen haben.',
    'different' => ':Attribute und :other müssen sich unterscheiden.',
    'digits' => ':Attribute muss :digits Ziffern lang sein.',
    'digits_between' => ':Attribute muss zwischen :min und :max Ziffern lang sein.',
    'email' => ':Attribute muss eine gültige E-Mail-Adresse sein.',
    'enum' => 'Der gewählte Wert für :attribute ist ungültig.',
    'exists' => 'Der gewählte Wert für :attribute ist ungültig.',
    'extensions' => ':Attribute muss eine dieser Dateiendungen haben: :values.',
    'file' => ':Attribute muss eine Datei sein.',
    'filled' => ':Attribute muss ausgefüllt sein.',
    'gt' => [
        'numeric' => ':Attribute muss größer als :value sein.',
        'string' => ':Attribute muss länger als :value Zeichen sein.',
    ],
    'gte' => [
        'numeric' => ':Attribute muss mindestens :value sein.',
        'string' => ':Attribute muss mindestens :value Zeichen lang sein.',
    ],
    'image' => ':Attribute muss ein Bild sein.',
    'in' => 'Der gewählte Wert für :attribute ist ungültig.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'lt' => [
        'numeric' => ':Attribute muss kleiner als :value sein.',
        'string' => ':Attribute muss kürzer als :value Zeichen sein.',
    ],
    'lte' => [
        'numeric' => ':Attribute darf höchstens :value sein.',
        'string' => ':Attribute darf höchstens :value Zeichen lang sein.',
    ],
    'max' => [
        'array' => ':Attribute darf höchstens :max Einträge haben.',
        'file' => ':Attribute darf höchstens :max Kilobyte groß sein.',
        'numeric' => ':Attribute darf höchstens :max sein.',
        'string' => ':Attribute darf höchstens :max Zeichen lang sein.',
    ],
    'mimes' => ':Attribute muss eine Datei dieses Typs sein: :values.',
    'mimetypes' => ':Attribute muss eine Datei dieses Typs sein: :values.',
    'min' => [
        'array' => ':Attribute muss mindestens :min Einträge haben.',
        'file' => ':Attribute muss mindestens :min Kilobyte groß sein.',
        'numeric' => ':Attribute muss mindestens :min sein.',
        'string' => ':Attribute muss mindestens :min Zeichen lang sein.',
    ],
    'not_in' => 'Der gewählte Wert für :attribute ist ungültig.',
    'numeric' => ':Attribute muss eine Zahl sein.',
    'password' => [
        'letters' => ':Attribute muss mindestens einen Buchstaben enthalten.',
        'mixed' => ':Attribute muss Groß- und Kleinbuchstaben enthalten.',
        'numbers' => ':Attribute muss mindestens eine Ziffer enthalten.',
        'symbols' => ':Attribute muss mindestens ein Sonderzeichen enthalten.',
        'uncompromised' => ':Attribute ist in einem Datenleck aufgetaucht. Bitte wähle ein anderes.',
    ],
    'present' => ':Attribute muss vorhanden sein.',
    'regex' => ':Attribute hat ein ungültiges Format.',
    'required' => ':Attribute muss ausgefüllt werden.',
    'required_if' => ':Attribute muss ausgefüllt werden, wenn :other :value ist.',
    'required_unless' => ':Attribute muss ausgefüllt werden, außer :other ist :values.',
    'required_with' => ':Attribute muss ausgefüllt werden, wenn :values angegeben ist.',
    'required_without' => ':Attribute muss ausgefüllt werden, wenn :values nicht angegeben ist.',
    'same' => ':Attribute und :other müssen übereinstimmen.',
    'size' => [
        'array' => ':Attribute muss genau :size Einträge haben.',
        'file' => ':Attribute muss :size Kilobyte groß sein.',
        'numeric' => ':Attribute muss genau :size sein.',
        'string' => ':Attribute muss genau :size Zeichen lang sein.',
    ],
    'string' => ':Attribute muss ein Text sein.',
    'unique' => ':Attribute ist schon vergeben.',
    'uploaded' => ':Attribute konnte nicht hochgeladen werden.',
    'url' => ':Attribute muss eine gültige Adresse (URL) sein.',

    'custom' => [
        'username' => [
            'regex' => 'Der Benutzername darf nur Kleinbuchstaben, Ziffern, Punkt, Binde- und Unterstrich enthalten.',
        ],
    ],

    // Feldnamen, wie sie in Fehlermeldungen erscheinen
    'attributes' => [
        'name' => 'Name',
        'username' => 'Benutzername',
        'password' => 'Passwort',
        'role' => 'Rolle',
        'is_active' => 'Aktiv',
    ],
];
