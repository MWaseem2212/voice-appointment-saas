<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Small key/value store for settings the admin edits (trial days, trial credit, default prices). */
class Setting extends Model
{
    protected $table = 'app_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Saved value, or the default from config/saas.php when the admin has not changed it. */
    public static function value(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);

        return ($row && $row->value !== null && $row->value !== '') ? $row->value : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public static function trialDays(): int
    {
        return (int) static::value('trial_days', config('saas.trial_days'));
    }

    public static function trialCredit(): float
    {
        return (float) static::value('trial_credit', config('saas.trial_credit'));
    }

    public static function defaultMessageRate(): float
    {
        return (float) static::value('default_message_rate', config('saas.default_message_rate'));
    }

    public static function defaultVoiceRate(): float
    {
        return (float) static::value('default_voice_rate', config('saas.default_voice_rate'));
    }
}
