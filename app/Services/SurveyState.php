<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;

/** Результат проверки доступа к опросу по короткой ссылке. */
class SurveyState
{
    public const FORM = 'form';

    public function __construct(
        public string $kind,
        public int $http,
        public ?string $message = null,
        public ?ShortLink $link = null,
        public ?Poll $poll = null,
    ) {
    }

    public function isForm(): bool
    {
        return $this->kind === self::FORM;
    }
}
