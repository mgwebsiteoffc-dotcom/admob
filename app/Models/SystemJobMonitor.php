<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemJobMonitor extends Model
{
    protected $table = 'system_jobs_monitor';

    protected $guarded = ['id'];

    protected $casts = [
        'attempts' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public static function begin(string $jobClass, ?int $organizationId = null, string $queue = 'default'): self
    {
        return static::create([
            'job_class' => $jobClass,
            'queue' => $queue,
            'organization_id' => $organizationId,
            'status' => 'running',
            'started_at' => now(),
            'attempts' => 1,
        ]);
    }

    public function complete(): void
    {
        $this->forceFill(['status' => 'completed', 'finished_at' => now(), 'last_error' => null])->saveQuietly();
    }

    public function fail(string $error): void
    {
        $this->forceFill(['status' => 'failed', 'finished_at' => now(), 'last_error' => substr($error, 0, 2000)])->saveQuietly();
    }
}
