<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function test_initials_are_built_from_the_name(): void
    {
        $this->assertSame('AO', (new User(['name' => 'Ada Obi']))->initials);
    }
}
