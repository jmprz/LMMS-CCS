<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = ['quiz_id', 'question_text', 'points', 'type', 'learning_topic_id', 'research_item_key', 'original_number'];

public function quiz()
{
    return $this->belongsTo(Quiz::class);
}

public function options()
{
    return $this->hasMany(Option::class);
}
}
