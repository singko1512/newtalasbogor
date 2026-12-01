<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'priority',
        'label',
        'response_time_minutes',
        'resolution_time_minutes',
        'warning_threshold_percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'response_time_minutes' => 'integer',
            'resolution_time_minutes' => 'integer',
            'warning_threshold_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function formattedResponseTarget(): string
    {
        return $this->formatMinutes($this->response_time_minutes);
    }

    public function formattedResolutionTarget(): string
    {
        return $this->formatMinutes($this->resolution_time_minutes);
    }

    private function formatMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.' menit';
        }

        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        return $rem > 0 ? "{$hours} jam {$rem} menit" : "{$hours} jam";
    }
}
