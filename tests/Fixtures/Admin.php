<?php

declare(strict_types=1);

namespace Happenv\FilamentPasskeys\Tests\Fixtures;

/**
 * An account of another guard, kept in a table of its own.
 */
class Admin extends User
{
    protected $table = 'admins';
}
