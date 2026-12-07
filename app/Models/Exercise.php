<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Exercise extends Model
{
    protected $fillable = [
        'workout_day_id',
        'name',
        'sets',
        'reps',
        'exercise_type',
        'load',
        'group_key',
        'rest_time',
        'observation',
        'video_url',
        'order',
    ];

    public function isSeconds(): bool
    {
        return $this->exercise_type === 'seconds';
    }

    /** "Repetições" ou "Segundos", para mostrar ao lado do valor. */
    public function amountLabel(): string
    {
        return $this->isSeconds() ? 'Segundos' : 'Repetições';
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(WorkoutDay::class, 'workout_day_id');
    }

    public function getEmbedVideoUrlAttribute(): ?string
    {
        if (!$this->video_url) {
            return null;
        }

        $url = trim($this->video_url);

        if (str_contains($url, 'youtube.com/embed/') || str_contains($url, 'player.vimeo.com/video/')) {
            return $url;
        }

        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([^&?/]+)~', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        if (preg_match('~\.(gif|png|jpe?g|webp|mp4)(\?.*)?$~i', $url)) {
            return $url;
        }

        return null;
    }
}
