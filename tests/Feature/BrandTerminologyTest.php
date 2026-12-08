<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Terms docs/brand-copy-standards.md retires must not come back into the copy
 * people read. Renames have been requested one screen at a time, and the old
 * wording has survived on a second screen more than once.
 */
class BrandTerminologyTest extends TestCase
{
    /**
     * Retired term => why it was retired, shown when the test fails.
     *
     * @var array<string, string>
     */
    private const RETIRED = [
        // Borrowed "Shared Resource" from the Verified Shared Resource Rate(tm)
        // operating model for what is really the loaded wage.
        'Safe Zone Rate' => 'Use "Initial Mobilization Rate".',
        'Safe-Zone Rate' => 'Use "Initial Mobilization Rate".',
        // Another company's trademark.
        'Kelley Blue Book' => 'Use "The Financial Procurement System for Security Services".',
        'Kelly Blue Book' => 'Use "The Financial Procurement System for Security Services".',
        // Superseded positioning line.
        'Financial Operating System' => 'Use "The Financial Procurement System for Security Services".',
    ];

    public function test_retired_terms_are_absent_from_the_copy_people_read(): void
    {
        $failures = [];
        foreach ($this->sourceFiles() as $file) {
            $contents = file_get_contents($file);
            foreach (self::RETIRED as $term => $instead) {
                if (stripos($contents, $term) !== false) {
                    $failures[] = str_replace(base_path().'/', '', $file).': "'.$term.'". '.$instead;
                }
            }
        }

        $this->assertSame([], $failures, 'Retired wording is still on screen.');
    }

    public function test_the_calculator_names_the_initial_mobilization_rate(): void
    {
        $budget = file_get_contents(resource_path('views/calculators/budget.blade.php'));

        $this->assertStringContainsString('Initial Mobilization Rate', $budget);
    }

    /** Blade views and the PHP that builds copy, never the standards doc itself. */
    private function sourceFiles(): array
    {
        $found = [];
        foreach ([resource_path('views'), app_path()] as $root) {
            $directory = new \RecursiveDirectoryIterator($root);
            foreach (new \RecursiveIteratorIterator($directory) as $file) {
                if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                    $found[] = $file->getPathname();
                }
            }
        }
        $this->assertGreaterThan(100, count($found), 'The copy sweep found almost nothing.');

        return $found;
    }
}
