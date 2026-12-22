<?php

namespace Stepanenko3\NovaHealth\Tests;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Spatie\SslCertificate\SslCertificate;
use Stepanenko3\NovaHealth\Checks\OutdatedPackagesCheck;
use Stepanenko3\NovaHealth\Checks\SslCheck;

class ChecksTest extends TestCase
{
    #[Test]
    public function ssl_days_until_expiration_are_positive_whole_days(): void
    {
        $certificate = $this->certificateValidForDays(30);

        $meta = (new ReflectionMethod(SslCheck::class, 'buildMetaData'))
            ->invoke(SslCheck::new()->domain('example.test'), $certificate);

        $this->assertContains($meta['expiration_date_in_days'], [29, 30]);
        $this->assertSame('example.test', $meta['domain']);
    }

    #[Test]
    public function ssl_check_names(): void
    {
        $this->assertSame('Ssl_laravel.com', SslCheck::new()->domain('laravel.com')->getName());
        $this->assertSame('Ssl', SslCheck::new()->getName());
    }

    #[Test]
    public function ssl_check_without_a_domain_fails_with_a_message(): void
    {
        $result = SslCheck::new()->run();

        $this->assertSame('failed', $result->status->value);
        $this->assertStringContainsString('No domain', $result->notificationMessage);
    }

    #[Test]
    public function outdated_packages_runs_composer_in_the_project(): void
    {
        Process::fake(['*' => Process::result(json_encode(['installed' => [
            ['name' => 'spatie/laravel-health', 'version' => '1.42.0', 'latest' => '1.43.0'],
        ]]))]);
        chdir(sys_get_temp_dir()); // like a web request, whose working directory is public/

        $result = OutdatedPackagesCheck::new()->failWhenOutdatedPackagesIsHigher(2)->run();

        $this->assertSame('ok', $result->status->value);
        $this->assertSame('Outdated packages: 1', $result->getShortSummary());
        $this->assertSame('spatie/laravel-health', $result->meta['outdated'][0]->name);
        Process::assertRan(fn (PendingProcess $process) => $process->path === base_path()
            && $process->command === ['composer', 'outdated', '--direct', '--format=json', '--no-interaction']);

        $failed = OutdatedPackagesCheck::new()->composerBinary('php /usr/bin/composer')->run();
        $this->assertSame('failed', $failed->status->value);
        Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'php' && $process->command[1] === '/usr/bin/composer');
    }

    #[Test]
    public function outdated_packages_gives_composer_a_home_when_the_server_has_none(): void
    {
        Process::fake(['*' => Process::result(json_encode(['installed' => []]))]);
        $home = getenv('HOME');
        $composerHome = getenv('COMPOSER_HOME');
        putenv('HOME');
        putenv('COMPOSER_HOME');

        try {
            $result = OutdatedPackagesCheck::new()->run();
        } finally {
            putenv($home === false ? 'HOME' : "HOME={$home}");
            putenv($composerHome === false ? 'COMPOSER_HOME' : "COMPOSER_HOME={$composerHome}");
        }

        $this->assertSame('ok', $result->status->value);
        $this->assertDirectoryExists(storage_path('framework/composer'));
        Process::assertRan(fn (PendingProcess $process) => ($process->environment['COMPOSER_HOME'] ?? null) === storage_path('framework/composer'));
    }

    private function certificateValidForDays(int $days): SslCertificate
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'example.test'], $key);
        openssl_x509_export(openssl_csr_sign($csr, null, $key, $days), $pem);

        return SslCertificate::createFromString($pem);
    }
}
