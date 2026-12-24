<?php

declare(strict_types=1);

namespace LMWF\Tests\Session;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests the session with an actual web server, as PHP sessions cannot be tested
 * in CLI.
 */
final class SessionHttpTest extends TestCase
{
    private const string SESSION_COOKIE_NAME = 'LMWFTEST';
    private const int START_TIMEOUT_S = 5;

    private string $address;
    private string $sessionDirPath;

    /**
     * @var resource
     */
    private mixed $server;

    #[\Override]
    public function setUp(): void
    {
        $this->sessionDirPath = sys_get_temp_dir() . '/lmwf-' . bin2hex(random_bytes(8));
        mkdir($this->sessionDirPath);
        $this->address = $this->findFreeAddress();

        $server = proc_open(
            [
                PHP_BINARY,
                '-d', "session.save_path={$this->sessionDirPath}",
                '-d', 'session.name=' . self::SESSION_COOKIE_NAME,
                '-S', $this->address,
                __DIR__ . '/resources/server.php',
            ],
            [['file', '/dev/null', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );
        if (false === $server) {
            throw new RuntimeException('Could not start the web server.');
        }
        $this->server = $server;
        $this->waitForServer();
    }

    #[\Override]
    public function tearDown(): void
    {
        proc_terminate($this->server);
        proc_close($this->server);

        $sessionFilePaths = glob("{$this->sessionDirPath}/*");
        foreach (false === $sessionFilePaths ? [] : $sessionFilePaths as $path) {
            unlink($path);
        }
        rmdir($this->sessionDirPath);
    }

    public function testCookieIsProtected(): void
    {
        $cookies = $this->request('/')['cookies'];

        self::assertCount(1, $cookies);
        self::assertStringContainsStringIgnoringCase('; secure', $cookies[0]);
        self::assertStringContainsStringIgnoringCase('; httponly', $cookies[0]);
        self::assertStringContainsStringIgnoringCase('; samesite=lax', $cookies[0]);
    }

    public function testIdNotGeneratedByServerIsRefused(): void
    {
        $chosenId = 'chosenbyattacker1234567890';

        self::assertNotSame($chosenId, $this->getNewId($this->request('/', $chosenId)));
    }

    public function testLoggingInRenewsId(): void
    {
        $idBefore = $this->getNewId($this->request('/'));
        $idAfter = $this->getNewId($this->request('/log-in', $idBefore));

        self::assertNotSame($idBefore, $idAfter);
        self::assertSame('user', $this->request('/', $idAfter)['body']);
        self::assertSame('', $this->request('/', $idBefore)['body'], 'The old ID gives access to the account.');
    }

    public function testLoggingOutRenewsId(): void
    {
        $idBefore = $this->getNewId($this->request('/log-in'));
        $idAfter = $this->getNewId($this->request('/log-out', $idBefore));

        self::assertNotSame($idBefore, $idAfter);
        self::assertSame('', $this->request('/', $idAfter)['body']);
        self::assertSame('', $this->request('/', $idBefore)['body'], 'The old ID still gives access to the account.');
    }

    public function testResponseCookiesDoNotReplaceSessionCookie(): void
    {
        $response = $this->request('/cookies');

        self::assertCount(3, $response['cookies']);
        self::assertNotSame('', $this->getNewId($response));
        self::assertContains('theme=dark', $response['cookies']);
        self::assertContains('lang=fr', $response['cookies']);
    }

    /**
     * @return non-empty-string An address with a port that is not in use.
     */
    private function findFreeAddress(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if (false === $socket) {
            throw new RuntimeException('Could not find a free port.');
        }
        $address = stream_socket_get_name($socket, remote: false);
        fclose($socket);
        if (false === $address || '' === $address) {
            throw new RuntimeException('Could not find a free port.');
        }
        return $address;
    }

    /**
     * @param array{body: string, cookies: list<string>} $response
     * @return string The last session ID set by the response.
     */
    private function getNewId(array $response): string
    {
        $id = null;
        foreach ($response['cookies'] as $cookie) {
            if (str_starts_with($cookie, self::SESSION_COOKIE_NAME . '=')) {
                $id = substr(explode(';', $cookie)[0], strlen(self::SESSION_COOKIE_NAME) + 1);
            }
        }
        self::assertNotNull($id, 'The response does not set a new session ID.');
        return $id;
    }

    /**
     * @return array{body: string, cookies: list<string>}
     */
    private function request(string $path, ?string $sessionId = null): array
    {
        $body = file_get_contents("http://{$this->address}{$path}", context: stream_context_create(['http' => [
            'header' => null === $sessionId ? '' : 'Cookie: ' . self::SESSION_COOKIE_NAME . "=$sessionId",
        ]]));
        self::assertIsString($body);

        $cookies = [];
        foreach (http_get_last_response_headers() ?? [] as $header) {
            if (0 === stripos($header, 'set-cookie:')) {
                $cookies[] = trim(substr($header, strlen('set-cookie:')));
            }
        }
        return ['body' => $body, 'cookies' => $cookies];
    }

    private function isServerReady(): bool
    {
        // A refused connection triggers a warning, but is expected here.
        set_error_handler(static fn (): bool => true);
        try {
            $socket = stream_socket_client("tcp://{$this->address}");
        } finally {
            restore_error_handler();
        }
        if (false === $socket) {
            return false;
        }
        fclose($socket);
        return true;
    }

    private function waitForServer(): void
    {
        $deadline = microtime(as_float: true) + self::START_TIMEOUT_S;
        while (!$this->isServerReady()) {
            if (microtime(as_float: true) > $deadline) {
                throw new RuntimeException('The web server did not start in time.');
            }
            usleep(10_000);
        }
    }
}
