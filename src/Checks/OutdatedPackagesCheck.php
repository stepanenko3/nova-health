<?php

namespace Stepanenko3\NovaHealth\Checks;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class OutdatedPackagesCheck extends Check
{
    protected int $failWhenOutdatedPackagesIsHigher = 1;

    protected string $composer = 'composer';

    /**
     * The composer binary, if `composer` is not on the web server's PATH.
     */
    public function composerBinary(
        string $composer,
    ): self {
        $this->composer = $composer;

        return $this;
    }

    public function failWhenOutdatedPackagesIsHigher(
        int $failWhenOutdatedPackagesIsHigher,
    ): self {
        $this->failWhenOutdatedPackagesIsHigher = $failWhenOutdatedPackagesIsHigher;

        return $this;
    }

    public function run(): Result
    {
        // Run in the project: a web request's working directory is public/.
        $process = Process::path(base_path())->timeout(120);

        // Composer stops when neither HOME nor COMPOSER_HOME is set, which is common for
        // PHP-FPM, `php artisan serve` in containers and supervisor workers.
        if ((string) getenv('COMPOSER_HOME') === '' && (string) getenv('HOME') === '') {
            File::ensureDirectoryExists($home = storage_path('framework/composer'));

            $process = $process->env(['COMPOSER_HOME' => $home]);
        }

        $result = $process->run([...explode(' ', $this->composer), 'outdated', '--direct', '--format=json', '--no-interaction']);

        if ($result->failed()) {
            throw new RuntimeException('Composer outdated failed: ' . $result->errorOutput());
        }

        $json = json_decode(
            json: $result->output(),
            flags: JSON_THROW_ON_ERROR,
        );

        $outdatedCount = count($json?->installed ?? []);

        $result = Result::make()
            ->ok()
            ->shortSummary(
                "Outdated packages: {$outdatedCount}"
            )
            ->meta([
                'outdated' => $json?->installed ?? [],
            ]);

        if ($outdatedCount >= $this->failWhenOutdatedPackagesIsHigher) {
            return $result->failed(
                "There are {$outdatedCount} outdated packages which is higher or equal to the allowed {$this->failWhenOutdatedPackagesIsHigher}",
            );
        }

        return $result;
    }
}
