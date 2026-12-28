<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SupabaseMigrationsTest extends TestCase
{
    public function test_every_migration_has_a_supabase_file_with_the_same_name(): void
    {
        $migrationsPath = dirname(__DIR__, 2).'/database/migrations';

        $migrations = array_map(basename(...), glob($migrationsPath.'/*.php'));
        $supabaseMigrations = array_map(basename(...), glob($migrationsPath.'/supabase/*.php'));

        $this->assertNotEmpty($migrations);
        $this->assertSame($migrations, $supabaseMigrations);
    }
}
