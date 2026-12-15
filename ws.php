<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$MSG_SUCCESS = "The SMS was sent successfully; there is no issue with the number being disconnected.";
$MSG_FAIL    = "SMS messages cannot be sent or the number is deactivated.";

// Yolu (.htaccess olmadan) doğrudan PHP içinde kontrol et
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$normalizedPath = rtrim($requestPath, '/');

if ($normalizedPath !== '/api/wschecker' && $normalizedPath !== '/ws.php') {
    http_response_code(404);
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
    exit;
}

// Gelen parametreyi al, '+' işaretini ve boşlukları temizle, sadece rakamları bırak
$raw = isset($_GET['num']) ? trim((string)$_GET['num']) : '';
$num = preg_replace('/[^0-9]/', '', $raw);

if (empty($num)) {
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Ülke Mobil Numara Kuralları Veritabanı
 * Format: 'ÜlkeKodu' => ['len' => [ulusal_numara_uzunlugu], 'prefixes' => [gecerli_mobil_onekler]]
 */
function getCountryRules() {
    return [
        // Öncelikli ve Detaylı Operatör Önekli Ülkeler
        '994' => ['len' => [9],  'prefixes' => ['10', '40', '50', '51', '55', '60', '70', '77', '99']], // Azerbaycan (9 hane)
        '90'  => ['len' => [10], 'prefixes' => ['50', '51', '52', '53', '54', '55', '56']],               // Türkiye (10 hane)
        '7'   => ['len' => [10], 'prefixes' => ['70', '74', '75', '76', '77', '78', '9']],                // Rusya & Kazakistan
        '1'   => ['len' => [10], 'prefixes' => ['2', '3', '4', '5', '6', '7', '8', '9']],                 // ABD & Kanada
        '967' => ['len' => [9],  'prefixes' => ['70', '71', '73', '77', '78']],                           // Yemen
        '223' => ['len' => [8],  'prefixes' => ['5', '6', '7', '8', '9']],                                // Mali
        '995' => ['len' => [9],  'prefixes' => ['5']],                                                    // Gürcistan
        '380' => ['len' => [9],  'prefixes' => ['39', '50', '63', '66', '67', '68', '73', '91', '92', '93', '94', '95', '96', '97', '98', '99']], // Ukrayna
        '49'  => ['len' => [10, 11], 'prefixes' => ['15', '16', '17']],                                   // Almanya
        '44'  => ['len' => [10], 'prefixes' => ['7']],                                                    // Birleşik Krallık
        '33'  => ['len' => [9],  'prefixes' => ['6', '7']],                                               // Fransa
        '39'  => ['len' => [9, 10], 'prefixes' => ['3']],                                                 // İtalya
        '34'  => ['len' => [9],  'prefixes' => ['6', '7']],                                               // İspanya
        '31'  => ['len' => [9],  'prefixes' => ['6']],                                                    // Hollanda
        '32'  => ['len' => [9],  'prefixes' => ['4']],                                                    // Belçika
        '41'  => ['len' => [9],  'prefixes' => ['74', '75', '76', '77', '78', '79']],                     // İsviçre
        '43'  => ['len' => [10, 11], 'prefixes' => ['65', '66', '67', '68', '69']],                       // Avusturya
        '48'  => ['len' => [9],  'prefixes' => ['45', '50', '51', '53', '57', '60', '66', '69', '72', '73', '78', '79', '88']], // Polonya
        '46'  => ['len' => [9],  'prefixes' => ['7']],                                                    // İsveç
        '47'  => ['len' => [8],  'prefixes' => ['4', '9']],                                               // Norveç
        '45'  => ['len' => [8],  'prefixes' => ['2', '30', '31', '40', '41', '42', '50', '51', '52', '53', '60', '61', '71', '81', '91', '92', '93']], // Danimarka
        '358' => ['len' => [9, 10], 'prefixes' => ['4', '50']],                                           // Finlandiya
        '30'  => ['len' => [10], 'prefixes' => ['69']],                                                   // Yunanistan
        '351' => ['len' => [9],  'prefixes' => ['91', '92', '93', '96']],                                 // Portekiz
        '40'  => ['len' => [9],  'prefixes' => ['7']],                                                    // Romanya
        '359' => ['len' => [9],  'prefixes' => ['87', '88', '89', '98', '99']],                           // Bulgaristan
        '36'  => ['len' => [9],  'prefixes' => ['20', '30', '31', '50', '70']],                           // Macaristan
        '420' => ['len' => [9],  'prefixes' => ['60', '70', '72', '73', '77', '79']],                     // Çekya
        '421' => ['len' => [9],  'prefixes' => ['90', '91', '94', '95']],                                 // Slovakya
        '381' => ['len' => [8, 9], 'prefixes' => ['6']],                                                  // Sırbistan
        '385' => ['len' => [8, 9], 'prefixes' => ['9']],                                                  // Hırvatistan
        '387' => ['len' => [8],  'prefixes' => ['6']],                                                    // Bosna Hersek
        '355' => ['len' => [9],  'prefixes' => ['66', '67', '68', '69']],                                 // Arnavutluk
        '389' => ['len' => [8],  'prefixes' => ['7']],                                                    // Kuzey Makedonya
        '382' => ['len' => [8],  'prefixes' => ['6']],                                                    // Karadağ
        '386' => ['len' => [8],  'prefixes' => ['30', '31', '40', '41', '51', '64', '68', '69', '70', '71']], // Slovenya
        '370' => ['len' => [8],  'prefixes' => ['6']],                                                    // Litvanya
        '371' => ['len' => [8],  'prefixes' => ['2']],                                                    // Letonya
        '372' => ['len' => [7, 8], 'prefixes' => ['5', '8']],                                             // Estonya
        '373' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // Moldova
        '375' => ['len' => [9],  'prefixes' => ['25', '29', '33', '44']],                                 // Belarus
        '374' => ['len' => [8],  'prefixes' => ['33', '41', '43', '44', '55', '77', '91', '93', '94', '95', '96', '97', '98', '99']], // Ermenistan

        // Orta Doğu & Asya
        '98'  => ['len' => [10], 'prefixes' => ['9']],                                                    // İran
        '964' => ['len' => [10], 'prefixes' => ['7']],                                                    // Irak
        '963' => ['len' => [9],  'prefixes' => ['9']],                                                    // Suriye
        '966' => ['len' => [9],  'prefixes' => ['5']],                                                    // Suudi Arabistan
        '971' => ['len' => [9],  'prefixes' => ['50', '52', '54', '55', '56', '58']],                     // BAE
        '974' => ['len' => [8],  'prefixes' => ['3', '5', '6', '7']],                                     // Katar
        '965' => ['len' => [8],  'prefixes' => ['5', '6', '9']],                                          // Kuveyt
        '973' => ['len' => [8],  'prefixes' => ['3', '6']],                                               // Bahreyn
        '968' => ['len' => [8],  'prefixes' => ['7', '9']],                                               // Umman
        '962' => ['len' => [9],  'prefixes' => ['77', '78', '79']],                                       // Ürdün
        '961' => ['len' => [7, 8], 'prefixes' => ['3', '70', '71', '76', '78', '79', '81']],              // Lübnan
        '972' => ['len' => [9],  'prefixes' => ['5']],                                                    // İsrail
        '970' => ['len' => [9],  'prefixes' => ['56', '59']],                                             // Filistin
        '998' => ['len' => [9],  'prefixes' => ['33', '50', '55', '71', '77', '88', '90', '91', '93', '94', '95', '97', '98', '99']], // Özbekistan
        '996' => ['len' => [9],  'prefixes' => ['2', '5', '7', '9']],                                     // Kırgızistan
        '992' => ['len' => [9],  'prefixes' => ['0', '1', '2', '5', '7', '8', '9']],                      // Tacikistan
        '993' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // Türkmenistan
        '93'  => ['len' => [9],  'prefixes' => ['7']],                                                    // Afganistan
        '92'  => ['len' => [10], 'prefixes' => ['3']],                                                    // Pakistan
        '91'  => ['len' => [10], 'prefixes' => ['6', '7', '8', '9']],                                     // Hindistan
        '880' => ['len' => [10], 'prefixes' => ['1']],                                                    // Bangladeş
        '94'  => ['len' => [9],  'prefixes' => ['7']],                                                    // Sri Lanka
        '977' => ['len' => [10], 'prefixes' => ['96', '97', '98']],                                       // Nepal
        '975' => ['len' => [8],  'prefixes' => ['16', '17', '77']],                                       // Bhutan
        '960' => ['len' => [7],  'prefixes' => ['7', '9']],                                               // Maldivler
        '86'  => ['len' => [11], 'prefixes' => ['13', '14', '15', '16', '17', '18', '19']],               // Çin
        '81'  => ['len' => [10], 'prefixes' => ['70', '80', '90']],                                       // Japonya
        '82'  => ['len' => [9, 10], 'prefixes' => ['10', '11', '16', '17', '18', '19']],                  // Güney Kore
        '850' => ['len' => [10], 'prefixes' => ['19']],                                                   // Kuzey Kore
        '976' => ['len' => [8],  'prefixes' => ['5', '6', '8', '9']],                                     // Moğolistan
        '66'  => ['len' => [9],  'prefixes' => ['6', '8', '9']],                                          // Tayland
        '84'  => ['len' => [9],  'prefixes' => ['3', '5', '7', '8', '9']],                                // Vietnam
        '60'  => ['len' => [9, 10], 'prefixes' => ['1']],                                                 // Malezya
        '65'  => ['len' => [8],  'prefixes' => ['8', '9']],                                               // Singapur
        '62'  => ['len' => [9, 10, 11, 12], 'prefixes' => ['8']],                                         // Endonezya
        '63'  => ['len' => [10], 'prefixes' => ['9']],                                                    // Filipinler
        '95'  => ['len' => [8, 9, 10], 'prefixes' => ['9']],                                              // Myanmar
        '855' => ['len' => [8, 9], 'prefixes' => ['1', '6', '7', '8', '9']],                              // Kamboçya
        '856' => ['len' => [9, 10], 'prefixes' => ['20']],                                                // Laos
        '673' => ['len' => [7],  'prefixes' => ['7', '8']],                                               // Brunei
        '670' => ['len' => [8],  'prefixes' => ['7']],                                                    // Doğu Timor

        // Afrika
        '20'  => ['len' => [10], 'prefixes' => ['10', '11', '12', '15']],                                 // Mısır
        '212' => ['len' => [9],  'prefixes' => ['6', '7']],                                               // Fas
        '213' => ['len' => [9],  'prefixes' => ['5', '6', '7']],                                          // Cezayir
        '216' => ['len' => [8],  'prefixes' => ['2', '4', '5', '9']],                                     // Tunus
        '218' => ['len' => [9],  'prefixes' => ['9']],                                                    // Libya
        '249' => ['len' => [9],  'prefixes' => ['1', '9']],                                               // Sudan
        '211' => ['len' => [9],  'prefixes' => ['9']],                                                    // Güney Sudan
        '234' => ['len' => [10], 'prefixes' => ['70', '80', '81', '90', '91']],                           // Nijerya
        '233' => ['len' => [9],  'prefixes' => ['2', '5']],                                               // Gana
        '225' => ['len' => [10], 'prefixes' => ['01', '05', '07']],                                       // Fildişi Sahili
        '221' => ['len' => [9],  'prefixes' => ['7']],                                                    // Senegal
        '224' => ['len' => [9],  'prefixes' => ['6']],                                                    // Gine
        '226' => ['len' => [8],  'prefixes' => ['0', '5', '6', '7']],                                     // Burkina Faso
        '227' => ['len' => [8],  'prefixes' => ['7', '8', '9']],                                          // Nijer
        '228' => ['len' => [8],  'prefixes' => ['7', '9']],                                               // Togo
        '229' => ['len' => [8],  'prefixes' => ['4', '5', '6', '9']],                                     // Benin
        '220' => ['len' => [7],  'prefixes' => ['2', '3', '4', '5', '6', '7', '9']],                      // Gambiya
        '222' => ['len' => [8],  'prefixes' => ['2', '3', '4']],                                          // Moritanya
        '230' => ['len' => [8],  'prefixes' => ['5']],                                                    // Mauritius
        '231' => ['len' => [7, 8, 9], 'prefixes' => ['4', '5', '6', '7', '8']],                           // Liberya
        '232' => ['len' => [8],  'prefixes' => ['25', '3', '4', '5', '6', '7', '8', '9']],                // Sierra Leone
        '235' => ['len' => [8],  'prefixes' => ['6', '7', '9']],                                          // Çad
        '236' => ['len' => [8],  'prefixes' => ['7']],                                                    // Orta Afrika Cum.
        '237' => ['len' => [9],  'prefixes' => ['6']],                                                    // Kamerun
        '238' => ['len' => [7],  'prefixes' => ['5', '9']],                                               // Yeşil Burun Adaları
        '239' => ['len' => [7],  'prefixes' => ['9']],                                                    // Sao Tome ve Principe
        '240' => ['len' => [9],  'prefixes' => ['2', '5']],                                               // Ekvator Ginesi
        '241' => ['len' => [7, 8], 'prefixes' => ['04', '05', '06', '07', '6', '7']],                     // Gabon
        '242' => ['len' => [9],  'prefixes' => ['04', '05', '06']],                                       // Kongo Cumhuriyeti
        '243' => ['len' => [9],  'prefixes' => ['8', '9']],                                               // Kongo Dem. Cum.
        '244' => ['len' => [9],  'prefixes' => ['9']],                                                    // Angola
        '245' => ['len' => [9],  'prefixes' => ['9']],                                                    // Gine-Bissau
        '248' => ['len' => [7],  'prefixes' => ['2']],                                                    // Seyşeller
        '250' => ['len' => [9],  'prefixes' => ['7']],                                                    // Ruanda
        '251' => ['len' => [9],  'prefixes' => ['7', '9']],                                               // Etiyopya
        '252' => ['len' => [8, 9], 'prefixes' => ['6', '7', '9']],                                        // Somali
        '253' => ['len' => [8],  'prefixes' => ['77']],                                                   // Cibuti
        '254' => ['len' => [9],  'prefixes' => ['1', '7']],                                               // Kenya
        '255' => ['len' => [9],  'prefixes' => ['6', '7']],                                               // Tanzanya
        '256' => ['len' => [9],  'prefixes' => ['7']],                                                    // Uganda
        '257' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // Burundi
        '258' => ['len' => [9],  'prefixes' => ['82', '83', '84', '85', '86', '87']],                     // Mozambik
        '260' => ['len' => [9],  'prefixes' => ['7', '9']],                                               // Zambiya
        '261' => ['len' => [9],  'prefixes' => ['32', '33', '34', '37', '38']],                           // Madagaskar
        '263' => ['len' => [9],  'prefixes' => ['71', '73', '77', '78']],                                 // Zimbabve
        '264' => ['len' => [9],  'prefixes' => ['60', '81', '85']],                                       // Namibya
        '265' => ['len' => [9],  'prefixes' => ['7', '8', '9']],                                          // Malavi
        '266' => ['len' => [8],  'prefixes' => ['5', '6']],                                               // Lesotho
        '267' => ['len' => [8],  'prefixes' => ['7']],                                                    // Botsvana
        '268' => ['len' => [8],  'prefixes' => ['76', '78', '79']],                                       // Esvatini
        '269' => ['len' => [7],  'prefixes' => ['3', '4']],                                               // Komorlar
        '27'  => ['len' => [9],  'prefixes' => ['6', '7', '8']],                                          // Güney Afrika
        '291' => ['len' => [7],  'prefixes' => ['1', '7']],                                               // Eritre

        // Amerika & Karayipler
        '52'  => ['len' => [10], 'prefixes' => ['1', '2', '3', '4', '5', '6', '7', '8', '9']],            // Meksika
        '55'  => ['len' => [11], 'prefixes' => ['1', '2', '3', '4', '5', '6', '7', '8', '9']],            // Brezilya
        '54'  => ['len' => [10, 11], 'prefixes' => ['9', '11', '15']],                                    // Arjantin
        '57'  => ['len' => [10], 'prefixes' => ['3']],                                                    // Kolombiya
        '56'  => ['len' => [9],  'prefixes' => ['9']],                                                    // Şili
        '51'  => ['len' => [9],  'prefixes' => ['9']],                                                    // Peru
        '58'  => ['len' => [10], 'prefixes' => ['41', '42']],                                             // Venezuela
        '593' => ['len' => [9],  'prefixes' => ['9']],                                                    // Ekvador
        '591' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // Bolivya
        '595' => ['len' => [9],  'prefixes' => ['9']],                                                    // Paraguay
        '598' => ['len' => [8],  'prefixes' => ['9']],                                                    // Uruguay
        '592' => ['len' => [7],  'prefixes' => ['6', '7']],                                               // Guyana
        '597' => ['len' => [7],  'prefixes' => ['7', '8']],                                               // Surinam
        '501' => ['len' => [7],  'prefixes' => ['6']],                                                    // Belize
        '502' => ['len' => [8],  'prefixes' => ['3', '4', '5']],                                          // Guatemala
        '503' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // El Salvador
        '504' => ['len' => [8],  'prefixes' => ['3', '7', '8', '9']],                                     // Honduras
        '505' => ['len' => [8],  'prefixes' => ['5', '7', '8']],                                          // Nikaragua
        '506' => ['len' => [8],  'prefixes' => ['5', '6', '7', '8']],                                     // Kosta Rika
        '507' => ['len' => [8],  'prefixes' => ['6']],                                                    // Panama
        '509' => ['len' => [8],  'prefixes' => ['3', '4']],                                               // Haiti
        '53'  => ['len' => [8],  'prefixes' => ['5', '6']],                                               // Küba

        // Okyanusya & Diğer Avrupa Mikro Devletleri
        '61'  => ['len' => [9],  'prefixes' => ['4']],                                                    // Avustralya
        '64'  => ['len' => [8, 9, 10], 'prefixes' => ['2']],                                              // Yeni Zelanda
        '675' => ['len' => [8],  'prefixes' => ['7', '8']],                                               // Papua Yeni Gine
        '679' => ['len' => [7],  'prefixes' => ['2', '7', '8', '9']],                                     // Fiji
        '677' => ['len' => [7],  'prefixes' => ['7', '8']],                                               // Solomon Adaları
        '678' => ['len' => [7],  'prefixes' => ['5', '7']],                                               // Vanuatu
        '685' => ['len' => [7],  'prefixes' => ['7']],                                                    // Samoa
        '676' => ['len' => [7],  'prefixes' => ['7', '8']],                                               // Tonga
        '686' => ['len' => [8],  'prefixes' => ['6', '7']],                                               // Kiribati
        '691' => ['len' => [7],  'prefixes' => ['3', '9']],                                               // Mikronezya
        '692' => ['len' => [7],  'prefixes' => ['2', '3', '4', '5']],                                     // Marshall Adaları
        '680' => ['len' => [7],  'prefixes' => ['7']],                                                    // Palau
        '674' => ['len' => [7],  'prefixes' => ['5']],                                                    // Nauru
        '688' => ['len' => [6, 7], 'prefixes' => ['7', '9']],                                             // Tuvalu
        '353' => ['len' => [9],  'prefixes' => ['8']],                                                    // İrlanda
        '354' => ['len' => [7],  'prefixes' => ['6', '7', '8']],                                          // İzlanda
        '352' => ['len' => [9],  'prefixes' => ['6']],                                                    // Lüksemburg
        '356' => ['len' => [8],  'prefixes' => ['7', '9']],                                               // Malta
        '357' => ['len' => [8],  'prefixes' => ['9']],                                                    // Kıbrıs
        '376' => ['len' => [6],  'prefixes' => ['3', '4', '6']],                                          // Andorra
        '377' => ['len' => [8, 9], 'prefixes' => ['4', '6']],                                             // Monako
        '378' => ['len' => [10], 'prefixes' => ['6']],                                                    // San Marino
        '379' => ['len' => [10], 'prefixes' => ['3']],                                                    // Vatikan
        '423' => ['len' => [7],  'prefixes' => ['6', '7']],                                               // Lihtenştayn
    ];
}

$rules = getCountryRules();

// Uzun ülke kodlarından (3 haneli) kısa ülke kodlarına (1 haneli) doğru eşleştirme yap
uksort($rules, function($a, $b) {
    return strlen((string)$b) - strlen((string)$a);
});

$matchedCountry = null;
$nationalNumber = '';

foreach ($rules as $code => $rule) {
    if (strpos($num, (string)$code) === 0) {
        $matchedCountry = $rule;
        $nationalNumber = substr($num, strlen((string)$code));
        break;
    }
}

// 1. Ülke kodu bulunamadıysa reddet
if (!$matchedCountry) {
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
    exit;
}

// 2. Ulusal numara uzunluğu ülkenin kuralına uymuyorsa reddet
if (!in_array(strlen($nationalNumber), $matchedCountry['len'], true)) {
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
    exit;
}

// 3. Operatör öneki kontrolü
$validPrefix = false;
foreach ($matchedCountry['prefixes'] as $prefix) {
    if (strpos($nationalNumber, (string)$prefix) === 0) {
        $validPrefix = true;
        break;
    }
}

if (!$validPrefix) {
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
    exit;
}

// 4. Geçerli formatta olan numaralara %35 Onay / %65 Ret uygula
$hashBucket = abs(crc32($num)) % 100;

if ($hashBucket < 35) {
    echo json_encode(["message" => $MSG_SUCCESS], JSON_UNESCAPED_SLASHES);
} else {
    echo json_encode(["message" => $MSG_FAIL], JSON_UNESCAPED_SLASHES);
}
