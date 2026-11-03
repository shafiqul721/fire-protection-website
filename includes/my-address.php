<?php
/**
 * Malaysian address helpers (shared by appointment.php on the server and
 * assets/js/appointment-address.js in the browser).
 *
 * - my_states()            : the 16 valid states / federal territories
 * - my_state_from_postcode : which state a 5-digit postcode belongs to (null = not a real Malaysian postcode)
 * - my_address_data()      : data handed to the browser (ranges + known cities with postcodes)
 *
 * The postcode RANGES are authoritative and are used for hard validation.
 * The CITIES list is a lookup aid (suggestions / auto-fill) covering the main towns;
 * it is NOT exhaustive, so a city that is not listed can still be typed in manually.
 */

function my_states(): array {
    return ['Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak', 'Perlis', 'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu', 'Kuala Lumpur', 'Labuan', 'Putrajaya'];
}

/** [state, from, to] */
function my_postcode_ranges(): array {
    return [
        ['Perlis', 1000, 2999],
        ['Kedah', 5000, 9999],
        ['Pulau Pinang', 10000, 14999],
        ['Kelantan', 15000, 18999],
        ['Terengganu', 20000, 24999],
        ['Pahang', 25000, 28999],
        ['Pahang', 39000, 39999],
        ['Pahang', 49000, 49000],
        ['Pahang', 69000, 69000],
        ['Perak', 30000, 36999],
        ['Selangor', 40000, 48999],
        ['Selangor', 63000, 63999],
        ['Selangor', 68000, 68999],
        ['Kuala Lumpur', 50000, 60000],
        ['Putrajaya', 62000, 62999],
        ['Negeri Sembilan', 70000, 73999],
        ['Melaka', 75000, 78999],
        ['Johor', 79000, 86999],
        ['Labuan', 87000, 87999],
        ['Sabah', 88000, 91999],
        ['Sarawak', 93000, 98999],
    ];
}

function my_state_from_postcode(string $postcode): ?string {
    if (!preg_match('/^\d{5}$/', $postcode)) return null;
    $n = (int)$postcode;
    foreach (my_postcode_ranges() as [$state, $from, $to]) {
        if ($n >= $from && $n <= $to) return $state;
    }
    return null;
}

/** state => [ city => [postcodes...] ] */
function my_cities(): array {
    return [

        'Selangor' => [
            'Subang Jaya' => ['47500', '47600', '47610', '47620', '47630', '47640', '47650'],
            'Petaling Jaya' => ['46000', '46050', '46100', '46150', '46200', '46300', '46350', '46400', '46500', '47300', '47400'],
            'Shah Alam' => ['40000', '40100', '40150', '40170', '40200', '40300', '40400', '40450', '40460', '40470'],
            'Klang' => ['41000', '41050', '41100', '41150', '41200', '41250', '41300', '41400', '41500', '42000'],
            'Puchong' => ['47100', '47110', '47120', '47130', '47140', '47150'],
            'Kajang' => ['43000'],
            'Bangi' => ['43650'],
            'Seri Kembangan' => ['43300'],
            'Cheras (Selangor)' => ['43200'],
            'Semenyih' => ['43500'],
            'Sepang' => ['43900'],
            'Rawang' => ['48000'],
            'Sungai Buloh' => ['47000'],
            'Kota Damansara' => ['47810'],
            'Damansara Perdana' => ['47820'],
            'Ampang' => ['68000'],
            'Batu Caves' => ['68100'],
            'Cyberjaya' => ['63000'],
            'Kuala Selangor' => ['45000'],
            'Banting' => ['42700'],
            'Puncak Alam' => ['42300'],
        ],
        'Kuala Lumpur' => [
            'Kuala Lumpur' => ['50400', '50450', '50470', '50480', '50490', '51000', '51200', '52100', '53000', '53100', '53300', '54000', '55100', '55200', '56000', '56100', '57000', '58000', '58100', '58200', '59000', '59100', '59200', '60000'],
        ],
        'Pulau Pinang' => [
            'George Town' => ['10000', '10050', '10100', '10150', '10200', '10250', '10300', '10350', '10400', '10450', '10460', '10470', '10500', '10990'],
            'Bayan Lepas' => ['11900'],
            'Gelugor' => ['11700'],
            'Air Itam' => ['11500'],
            'Jelutong' => ['11600'],
            'Tanjung Bungah' => ['11200'],
            'Batu Ferringhi' => ['11100'],
            'Balik Pulau' => ['11000'],
            'Butterworth' => ['13000', '13050', '13100'],
            'Perai' => ['13600'],
            'Bukit Mertajam' => ['14000'],
            'Simpang Ampat' => ['14100'],
            'Nibong Tebal' => ['14300'],
        ],
        'Johor' => [
            'Johor Bahru' => ['80000', '80050', '80100', '80150', '80200', '80250', '80300', '80350', '80400', '80500', '80700', '81100', '81200'],
            'Skudai' => ['81300'],
            'Iskandar Puteri' => ['79000', '79100'],
            'Pasir Gudang' => ['81700'],
            'Masai' => ['81750'],
            'Kulai' => ['81000'],
            'Batu Pahat' => ['83000'],
            'Muar' => ['84000'],
            'Kluang' => ['86000'],
            'Segamat' => ['85000'],
            'Pontian' => ['82000'],
            'Kota Tinggi' => ['81900'],
            'Mersing' => ['86800'],
        ],
        'Perak' => [
            'Ipoh' => ['30000', '30010', '30020', '30100', '30200', '30250', '30300', '30350', '30450', '30500', '30590', '31400', '31450'],
            'Taiping' => ['34000'],
            'Teluk Intan' => ['36000'],
            'Sitiawan' => ['32000'],
            'Lumut' => ['32200'],
            'Kampar' => ['31900'],
            'Batu Gajah' => ['31000'],
            'Tapah' => ['35000'],
            'Bidor' => ['35500'],
            'Slim River' => ['35800'],
            'Tanjung Malim' => ['35900'],
            'Kuala Kangsar' => ['33000'],
            'Parit Buntar' => ['34200'],
        ],
        'Melaka' => [
            'Melaka' => ['75000', '75050', '75100', '75150', '75200', '75250', '75300', '75350', '75400', '75450', '75460'],
            'Alor Gajah' => ['78000'],
            'Jasin' => ['77000'],
        ],
        'Negeri Sembilan' => [
            'Seremban' => ['70000', '70100', '70200', '70300', '70400', '70450'],
            'Nilai' => ['71800'],
            'Port Dickson' => ['71000'],
            'Rembau' => ['71300'],
            'Kuala Pilah' => ['72000'],
            'Bahau' => ['72100'],
            'Tampin' => ['73000'],
        ],
        'Pahang' => [
            'Kuantan' => ['25000', '25050', '25100', '25150', '25200', '25250', '25300', '25350', '25990'],
            'Temerloh' => ['28000'],
            'Mentakab' => ['28400'],
            'Bentong' => ['28700'],
            'Raub' => ['27600'],
            'Jerantut' => ['27000'],
            'Kuala Lipis' => ['27200'],
            'Pekan' => ['26600'],
            'Cameron Highlands' => ['39000'],
            'Genting Highlands' => ['69000'],
        ],
        'Terengganu' => [
            'Kuala Terengganu' => ['20000', '20050', '20100', '20200', '20300', '20400', '20500'],
            'Kemaman' => ['24000'],
            'Dungun' => ['23000'],
            'Marang' => ['21600'],
            'Besut' => ['22200'],
        ],
        'Kelantan' => [
            'Kota Bharu' => ['15000', '15050', '15100', '15150', '15200', '15300', '15400', '15500'],
            'Pasir Mas' => ['17000'],
            'Tanah Merah' => ['17500'],
            'Gua Musang' => ['18300'],
            'Machang' => ['18500'],
            'Tumpat' => ['16200'],
        ],
        'Kedah' => [
            'Alor Setar' => ['05000', '05050', '05100', '05150', '05200', '05250', '05300', '05350', '05400', '05460', '05500', '05550', '05600'],
            'Sungai Petani' => ['08000'],
            'Kulim' => ['09000'],
            'Langkawi' => ['07000'],
            'Jitra' => ['06000'],
            'Baling' => ['09100'],
        ],
        'Perlis' => [
            'Kangar' => ['01000'],
            'Arau' => ['02600'],
            'Padang Besar' => ['02100'],
        ],
        'Sabah' => [
            'Kota Kinabalu' => ['88000', '88100', '88200', '88300', '88400', '88450', '88500', '88560', '88600', '88700', '88800'],
            'Sandakan' => ['90000', '90100', '90200'],
            'Tawau' => ['91000'],
            'Lahad Datu' => ['91100'],
            'Semporna' => ['91300'],
            'Keningau' => ['89000'],
            'Kudat' => ['89050'],
        ],
        'Sarawak' => [
            'Kuching' => ['93000', '93050', '93100', '93150', '93200', '93250', '93300', '93350', '93400', '93450', '93500', '93550', '93600'],
            'Miri' => ['98000', '98100', '98150'],
            'Sibu' => ['96000'],
            'Sarikei' => ['96100'],
            'Bintulu' => ['97000'],
            'Sri Aman' => ['95000'],
            'Limbang' => ['98700'],
            'Kapit' => ['96800'],
        ],
        'Putrajaya' => [
            'Putrajaya' => ['62000', '62050', '62100', '62150', '62200', '62250', '62300', '62502', '62510', '62520', '62570'],
        ],
        'Labuan' => [
            'Labuan' => ['87000', '87010'],
        ],
    ];
}

function my_address_data(): array {
    return [
        'states' => my_states(),
        'ranges' => array_map(fn($r) => ['state' => $r[0], 'from' => $r[1], 'to' => $r[2]], my_postcode_ranges()),
        'cities' => my_cities(),
    ];
}