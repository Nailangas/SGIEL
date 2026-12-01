<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ServicesTest extends TestCase
{
    public function testMailTransportFromAddressAndValidationGuards(): void
    {
        $valid = new MailTransport(['from_address' => 'no-reply@sgiel.local']);
        $this->assertSame('no-reply@sgiel.local', $valid->fromAddress());

        $invalid = new MailTransport(['from_address' => 'not-an-email']);
        $this->assertSame('', $invalid->fromAddress());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mail transport is disabled.');
        $valid->send('user@example.org', 'Asunto', 'Cuerpo');
    }

    public function testMailTransportSendsRecoveryAndKioskCodesViaFactory(): void
    {
        $captured = [];
        $factory = static function () use (&$captured): object {
            return new class($captured) {
                public string $Host = '';
                public int $Port = 0;
                public bool $SMTPAuth = false;
                public bool $SMTPAutoTLS = true;
                public string $Username = '';
                public string $Password = '';
                public string $SMTPSecure = '';
                public int $Timeout = 0;
                public int $SMTPDebug = 0;
                public string $CharSet = '';
                public string $Subject = '';
                public string $Body = '';
                public string $AltBody = '';
                public const ENCRYPTION_SMTPS = 'ssl';
                public const ENCRYPTION_STARTTLS = 'tls';
                public function __construct(private array &$captured) {}
                public function isSMTP(): void {}
                public function getSMTPInstance(): object { return new class { public int $Timelimit = 0; }; }
                public function setFrom(string $a, string $n = ''): bool { $this->captured['from'] = [$a, $n]; return true; }
                public function addAddress(string $a): bool { $this->captured['to'] = $a; return true; }
                public function isHTML(bool $isHtml): void { $this->captured['isHtml'] = $isHtml; }
                public function send(): bool
                {
                    $this->captured['subject'] = $this->Subject;
                    $this->captured['body'] = $this->Body;
                    $this->captured['alt'] = $this->AltBody;
                    return true;
                }
            };
        };

        $transport = new MailTransport([
            'enabled' => true,
            'local' => false,
            'host' => 'smtp.example.org',
            'port' => 587,
            'encryption' => 'starttls',
            'username' => 'sender@example.org',
            'password' => 'secret-token',
            'from_address' => 'sender@example.org',
            'from_name' => 'SGIEL',
        ], $factory);

        $transport->sendRecoveryCode('tutor@example.org', '123456');
        $this->assertSame('tutor@example.org', $captured['to']);
        $this->assertTrue($captured['isHtml']);
        $this->assertStringContainsString('123456', $captured['body']);
        $this->assertStringContainsString('123456', $captured['alt']);

        $transport->sendKioskVerificationCode('staff@example.org', '654321', 4);
        $this->assertSame('staff@example.org', $captured['to']);
        $this->assertStringContainsString('654321', $captured['body']);
        $this->assertStringContainsString('4 minutos', $captured['alt']);
    }

    public function testMailTransportRejectsInvalidOtpCodeAndNewlineSubject(): void
    {
        $transport = new MailTransport([
            'enabled' => true,
            'local' => true,
            'host' => '127.0.0.1',
            'port' => 1025,
            'encryption' => 'none',
            'username' => '',
            'password' => '',
            'from_address' => 'local@sgiel.test',
            'from_name' => 'SGIEL',
        ]);

        try {
            $transport->sendRecoveryCode('tutor@example.org', '12345');
            $this->fail('Expected InvalidArgumentException for 5-digit code');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Invalid recovery code.', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $transport->send('tutor@example.org', "Asunto\r\nInjected: 1", 'Cuerpo');
    }

    public function testPdfServiceBuildsInstitutionalHtmlAndValidPdfBinary(): void
    {
        $html = PdfService::buildInstitutionalHtml([
            'year' => 2026,
            'approved_at' => '2026-12-01 10:00:00',
            'title' => 'MEMORIA ANUAL <TEST>',
            'subtitle' => 'Ejercicio 2026',
            'body' => 'Contenido institucional resumido.',
            'historical' => true,
            'trace_code' => 'AUD-MEM-2026-TEST',
        ]);

        $this->assertStringContainsString('MEMORIA ANUAL &lt;TEST&gt;', $html);
        $this->assertStringContainsString('COPIA OFICIAL ANTERIOR', $html);
        $this->assertStringContainsString('AUD-MEM-2026-TEST', $html);
        $this->assertStringContainsString('25.326', $html);

        $pdfBinary = PdfService::outputHtmlToString($html, 'portrait', true);
        $this->assertStringStartsWith('%PDF-1.', $pdfBinary);
        $this->assertGreaterThan(1000, strlen($pdfBinary));
    }
}
