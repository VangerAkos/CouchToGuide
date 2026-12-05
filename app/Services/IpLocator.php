<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Looks up the city an IP address is in (used for the guide "City & IP match").
 *
 * Uses a public geo-IP service; set GEOIP_URL in .env to use another provider.
 * The URL must contain {ip} and return JSON with a "city" field.
 */
class IpLocator
{
    public function city(?string $ip): ?string
    {
        // Local and private addresses (127.0.0.1, 192.168.x.x …) cannot be located.
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        try {
            $url = str_replace('{ip}', rawurlencode($ip), (string) config('services.geoip.url'));
            $city = Http::timeout(5)->acceptJson()->get($url)->json('city');

            return is_string($city) && $city !== '' ? $city : null;
        } catch (Throwable) {
            return null;
        }
    }
}
