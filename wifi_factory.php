<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Wifi_model::class, function (Faker\Generator $faker) {
    $rssi = $faker->numberBetween(-55, -30);
    $noise = $faker->numberBetween(-91, -85);
    $snr = $rssi - $noise;
    $ssid = $faker->randomElement(['Office-WiFi', 'Guest-WiFi', 'Corp-Secure', 'Lab-Net', 'Demo-WLAN']);

    return [
        'agrctlrssi' => $rssi,
        'agrextrssi' => null,
        'agrctlnoise' => $noise,
        'agrextnoise' => null,
        'state' => 'running',
        'op_mode' => 'station',
        'lasttxrate' => $faker->randomElement([130, 300, 780, 866]),
        'lastassocstatus' => null,
        'maxrate' => null,
        'x802_11_auth' => null,
        'link_auth' => $faker->randomElement(['WPA2 Personal', 'WPA2 Personal', 'WPA3 Personal']),
        'bssid' => sprintf(
            '%02x:%02x:%02x:%02x:%02x:%02x',
            ($faker->numberBetween(0, 127) & 0xFE) | 0x02, // locally administered, unicast
            $faker->numberBetween(0, 255),
            $faker->numberBetween(0, 255),
            $faker->numberBetween(0, 255),
            $faker->numberBetween(0, 255),
            $faker->numberBetween(0, 255)
        ),
        'bssid_alias' => $faker->randomElement(['AP-1', 'AP-2', 'Floor-2', null]),
        'ssid' => $ssid,
        'mcs' => (string) $faker->numberBetween(5, 11),
        'channel' => '5Ghz 128 (80 Mhz, Active)',
        'snr' => $snr,
        'known_networks' => json_encode([
            [
                'ssid' => $ssid,
                'security_type' => 'WPA2 Personal',
                'last_connected' => (string) (time() - 86400),
                'captive' => 0,
            ],
        ]),
        'phy_mode' => '802.11ac',
        'country_code' => 'GB',
        'private_mac_address' => null,
        'private_mac_mode_user' => null,
    ];
});
