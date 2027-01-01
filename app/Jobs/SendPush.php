<?php

namespace App\Jobs;

use App\Support\AppSections;
use App\Support\Integrations\Push;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Рассылка на телефоны. Выполняется обработчиком очереди, пачками: одна задача на всех не успела бы за отведённое время.
 * Тексты уходят через Google и видны на заблокированном экране, поэтому личных данных в них быть не должно.
 */
class SendPush implements ShouldQueue
{
    use Queueable;

    private const CHUNK = 200;

    /** @param array{ru: string, kz: string} $title */
    public function __construct(private array $title, private array $body, private string $route, private array $tokenIds) {}

    public static function toAll(array $title, array $body, string $route): void
    {
        self::start([null], $title, $body, $route);
    }

    /** $route — раздел приложения, который откроется по нажатию */
    public static function toUsers(iterable $userIds, array $title, array $body, string $route): void
    {
        self::start(collect($userIds)->unique()->chunk(1000), $title, $body, $route);
    }

    /** @param iterable $groups группы сотрудников, null — все */
    private static function start(iterable $groups, array $title, array $body, string $route): void
    {
        try {
            $excluded = AppSections::usersWithoutPush($route);
            foreach ($groups as $userIds) {
                $ids = DB::table('push_tokens')->when($userIds, fn ($q) => $q->whereIn('user_id', $userIds))
                    ->when($excluded, fn ($q) => $q->whereNotIn('user_id', $excluded))->orderBy('id')->pluck('id');
                foreach ($ids->chunk(self::CHUNK) as $chunk) {
                    dispatch((new self($title, $body, $route, $chunk->values()->all()))->afterCommit());
                }
            }
        } catch (Throwable $e) {
            // Заявка или курс уже сохранены, сбой уведомления не должен показать ошибку
            report($e);
        }
    }

    public function handle(Push $push): void
    {
        try {
            $push->sendTo(DB::table('push_tokens')->whereIn('id', $this->tokenIds)->get(), $this->title, $this->body, $this->route);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
