<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Looks up the city an IP address is in (used for the guide "City & IP match").
 *
 * Uses a public geo-IP service over https; set GEOIP_URL in .env to use another provider.
 * The URL must be https, contain {ip} and return JSON with a "city" field.
 *
 * Note: this only shows where the connection comes from. A VPN exit in the right city
 * passes too, so treat the result as a hint, not as proof of identity.
 */
class IpLocator
{
    public function city(?string $ip): ?string
    {
        // Local and private addresses (127.0.0.1, 192.168.x.x …) cannot be located.
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $template = (string) config('services.geoip.url');

        // Plain http answers can be changed in transit, which would fake a "verified" location.
        if (! str_starts_with($template, 'https://')) {
            Log::warning('GEOIP_URL must use https; location check skipped.');

            return null;
        }

        try {
            $response = Http::timeout(5)->acceptJson()->get(str_replace('{ip}', rawurlencode($ip), $template));

            // ipwho.is says success:false, ip-api says status:"fail" for addresses it cannot place.
            if ($response->failed() || $response->json('success') === false || $response->json('status') === 'fail') {
                return null;
            }

            $city = $response->json('city');

            return is_string($city) && $city !== '' ? $city : null;
        } catch (Throwable) {
            return null;
        }
    }
}
