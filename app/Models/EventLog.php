<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EventLog extends Model
{
    public const LEVELS = ['info', 'warning', 'error', 'debug'];

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'user_name', 'level', 'action', 'description', 'device', 'ip'];

    public static function record(string $level, string $action, string $description, ?User $user = null): self
    {
        $user ??= Auth::user();

        return self::create([
            'user_id' => $user?->id,
            'user_name' => $user?->username,
            'level' => $level,
            'action' => $action,
            'description' => $description,
            'device' => self::describeDevice((string) request()->userAgent()),
            'ip' => request()->ip(),
        ]);
    }

    public static function describeDevice(string $agent): string
    {
        $find = function (array $names) use ($agent): string {
            foreach ($names as $needle => $label) {
                if (str_contains($agent, $needle)) {
                    return $label;
                }
            }

            return '?';
        };

        $browser = $find(['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system = $find(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']);

        return $browser.', '.$system;
    }
}
