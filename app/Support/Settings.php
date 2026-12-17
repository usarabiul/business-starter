<?php

namespace App\Support;

use App\Models\General;

/******************************
 * Site settings from the generals table (key, value), loaded once per request.
 *
 *   general()->title                      read (missing key = default or null)
 *   general()->title = 'My Site';         set
 *   general()->fill(['title' => 'My Site', 'mobile' => '017...'])->save();
 *   general()->save();                    writes only the changed keys
 ******************************/
class Settings
{
    // read as true / false
    const BOOLEANS = [
        'mail_status', 'sms_status',
        'login_status', 'register_status', 'forgot_password_status', 'login_otp', 'register_otp',
        'google_login', 'facebook_login', 'twitter_login',
    ];

    // read as array (saved as JSON)
    const ARRAYS = ['notifications_seen'];

    // value when the key is not saved yet
    const DEFAULTS = [
        'login_status' => true,
        'register_status' => true,
        'forgot_password_status' => true,
        'currency_decimal' => 0,
        'currency_position' => 0,
        'balance' => 0,
    ];

    protected static ?Settings $instance = null;

    protected array $values = [];

    protected array $changed = [];

    public static function instance(): static
    {
        return static::$instance ??= (new static)->load();
    }

    // next general() reads the table again
    public static function forget(): void
    {
        static::$instance = null;
    }

    public function load(): static
    {
        $this->values = General::pluck('value', 'key')->all();
        $this->changed = [];
        return $this;
    }

    public function __get($key)
    {
        if (!array_key_exists($key, $this->values)) {
            return static::DEFAULTS[$key] ?? null;
        }
        $value = $this->values[$key];
        if (in_array($key, static::BOOLEANS)) {
            return (bool) $value;
        }
        if (in_array($key, static::ARRAYS)) {
            return $value === null ? null : json_decode($value, true);
        }
        return $value;
    }

    public function __set($key, $value)
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_array($value)) {
            $value = json_encode($value);
        } elseif ($value !== null) {
            $value = (string) $value;
        }
        $this->values[$key] = $value;
        $this->changed[$key] = true;
    }

    public function __isset($key)
    {
        return $this->__get($key) !== null;
    }

    // ['title' => 'x', 'mobile' => 'y'] => each key = its value
    public function fill(array $data): static
    {
        foreach ($data as $key => $value) {
            $this->__set($key, $value);
        }
        return $this;
    }

    // changed keys only; a key not in the table yet is added
    public function save(): bool
    {
        foreach (array_keys($this->changed) as $key) {
            General::updateOrCreate(['key' => $key], ['value' => $this->values[$key]]);
        }
        $this->changed = [];
        return true;
    }

    public function toArray(): array
    {
        $out = [];
        foreach (array_keys(static::DEFAULTS + $this->values) as $key) {
            $out[$key] = $this->__get($key);
        }
        return $out;
    }

    public function logo()
    {
        return $this->logo ?: 'medies/no-logo.png';
    }

    public function favicon()
    {
        return $this->favicon ?: 'medies/no-favicon.png';
    }
}
