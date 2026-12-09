<?php

namespace RLuders\JWTAuth\Http\Controllers\Traits;

use Config;
use RLuders\JWTAuth\Models\Settings;

trait CanMakeUrl
{
    /**
     * Get a URL template by key.
     *
     * The plugin config (`rluders.jwtauth::<key>`, set from the .env file or
     * from config/rluders/jwtauth/config.php) takes precedence over the
     * backend setting, so each installation can override it without
     * touching the database.
     *
     * @param string $key Either `activation_url` or `reset_password_url`.
     *
     * @return string|null
     */
    protected function getUrlTemplate(string $key): ?string
    {
        $url = Config::get('rluders.jwtauth::' . $key);

        if (is_string($url) && $url !== '') {
            return $url;
        }

        return Settings::get($key);
    }

    /**
     * Make the URL with Code
     *
     * @param string $url
     * @param string $code
     *
     * @return string
     */
    protected function makeUrl(?string $url, string $code): string
    {
        $url = str_replace('{code}', $code, $url ?? '');

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $url = url($url);
        }

        return $url;
    }
}
