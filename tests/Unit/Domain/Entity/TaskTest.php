<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Entity;

use App\Domain\Entity\Task;
use App\Domain\Exception\ValidationException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TaskTest extends TestCase
{
    public static function blankTitles(): array
    {
        return [
            'empty' => [''],
            'spaces' => [str_repeat(' ', 10)],
            'non-breaking spaces' => [str_repeat("\u{00A0}", 10)],
        ];
    }

    #[DataProvider('blankTitles')]
    public function testItRejectsBlankTitles(string $title): void
    {
        $now = new DateTimeImmutable();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessageIs('The title cannot be empty.');

        new Task(uuid_create(UUID_TYPE_RANDOM), $title, null, 'pending', uuid_create(UUID_TYPE_RANDOM), $now, $now, null);
    }
}
