<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel\Ids;

use App\Kernel\Ids\PublicId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PublicIdTest extends TestCase
{
    #[Test]
    public function a_public_id_is_22_url_safe_characters(): void
    {
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{22}$/', PublicId::generate());
    }

    #[Test]
    public function public_ids_do_not_repeat(): void
    {
        $ids = array_map(static fn (): string => PublicId::generate(), range(1, 1000));

        $this->assertCount(1000, array_unique($ids));
    }

    #[Test]
    public function validation_accepts_only_the_generated_shape(): void
    {
        $this->assertTrue(PublicId::isValid(PublicId::generate()));
        $this->assertFalse(PublicId::isValid('short'));
        $this->assertFalse(PublicId::isValid(str_repeat('a', 21).'/'));
        $this->assertFalse(PublicId::isValid(str_repeat('a', 23)));
    }
}
