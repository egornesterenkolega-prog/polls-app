<?php

// Параметры индивидуального варианта №4 и прочие настройки системы опросов.
return [
    // Часовой пояс отображения дат (в БД всё хранится в UTC).
    'timezone' => 'Asia/Novosibirsk',

    // Короткая ссылка: 9 символов, только согласные латиницы в нижнем регистре.
    'code_length' => 9,
    'code_alphabet' => 'bcdfghjklmnpqrstvwxz',
    'code_regex' => '[bcdfghjklmnpqrstvwxz]{9}',
    'code_max_attempts' => 5,

    // Порог "подозрительности": секунд на один вопрос.
    'seconds_per_question' => 4,

    // Повторные открытия формы тем же браузером в этот срок не учитываются.
    'visit_dedupe_minutes' => 30,

    'login_max_attempts' => 5,
    'login_lock_seconds' => 60,

    'submit_per_minute' => 10,
    'api_per_minute' => 60,
];
