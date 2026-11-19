<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AudioItem extends Model
{
    protected $fillable = ['midad_id', 'title', 'category', 'scholar', 'speaker', 'type', 'topic', 'source', 'published_on'];

    protected function casts(): array
    {
        return ['published_on' => 'date'];
    }

    public function pageUrl(): string
    {
        return config('audio.base').'/lesson/'.$this->midad_id;
    }

    public function topicName(): string
    {
        return config("audio.topics.{$this->topic}.name") ?? config('audio.other_topic.name');
    }

    public function speakerName(): string
    {
        return $this->speaker ?: (config("audio.scholars.{$this->scholar}.name") ?? '');
    }
}
