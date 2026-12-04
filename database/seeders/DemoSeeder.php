<?php

namespace Database\Seeders;

use App\Models\ApiToken;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Демо-данные для проверки и Postman-коллекции: фиксированные короткие ссылки и API-токен.
 * ТОЛЬКО для разработки: в продакшене демо-токен нужно отозвать.
 */
class DemoSeeder extends Seeder
{
    public const DEMO_TOKEN = 'demo-token-for-postman-0123456789abcdef';

    public function run(): void
    {
        $polls = Poll::orderBy('id')->get();

        // Фиксированные коды (9 строчных согласных) под сценарии проверки.
        $demo = [
            'bcdfghjkl' => [$polls[0] ?? null, 'Демо: опубликованный опрос'],
            'mnpqrstvw' => [$polls[4] ?? null, 'Демо: закрытый опрос'],
            'wxzbcdfgh' => [$polls[6] ?? null, 'Демо: черновик'],
        ];
        foreach ($demo as $code => [$poll, $name]) {
            if ($poll) {
                ShortLink::firstOrCreate(['code' => $code], ['poll_id' => $poll->id, 'name' => $name, 'is_active' => true]);
            }
        }

        $admin = User::where('login', 'admin')->first();
        ApiToken::firstOrCreate(
            ['token_hash' => ApiToken::hash(self::DEMO_TOKEN)],
            ['user_id' => $admin->id, 'name' => 'Demo (Postman)']
        );
    }
}
