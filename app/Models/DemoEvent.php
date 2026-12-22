<?php

namespace App\Models;

use App\Enums\DemoEventKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kind'])]
class DemoEvent extends Model
{
    /** How long the demo keeps the rows its page counts. */
    public const KEEP_FOR_DAYS = 7;

    public static function record(DemoEventKind $kind): self
    {
        return static::create(['kind' => $kind]);
    }

    public static function countOf(DemoEventKind $kind): int
    {
        return static::where('kind', $kind)->count();
    }

    public static function latestOf(DemoEventKind $kind): ?self
    {
        return static::where('kind', $kind)->latest('id')->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => DemoEventKind::class];
    }
}
