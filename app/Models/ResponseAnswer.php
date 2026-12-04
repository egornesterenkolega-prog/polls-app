<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResponseAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['response_id', 'question_id', 'value_number', 'value_text'];

    public function selectedOptions(): HasMany
    {
        return $this->hasMany(ResponseAnswerOption::class, 'response_answer_id');
    }
}
