<?php

declare(strict_types=1);

namespace LMWF\Tests\Session;

use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Transformer\CsrfTransformer;
use LMWF\Session\Struct\SessionConf;
use LMWF\Session\SessionManager;
use PHPUnit\Framework\TestCase;

/**
 * The PHP session itself is not available in CLI, so the renewal of its ID is
 * tested in SessionHttpTest.
 */
final class SessionManagerTest extends TestCase
{
    private SessionManager $session;

    #[\Override]
    public function setUp(): void
    {
        $this->session = new SessionManager(new SessionConf(), []);
    }

    public function testLoggingInRenewsCsrfAndKeepsData(): void
    {
        $this->session->setCustom('key', 'value');
        $csrf = $this->session->getCsrf();

        $this->session->setCurrentUsername('user');

        self::assertSame('user', $this->session->getCurrentUsername());
        self::assertSame('value', $this->session->getCustom('key'));
        self::assertNotSame($csrf, $this->session->getCsrf());
    }

    public function testCustomValueIsNullIfItIsNotInTheSession(): void
    {
        self::assertNull($this->session->getCustom('key'));
    }

    public function testLoggingOutDeletesEverything(): void
    {
        $this->session->setCurrentUsername('user');
        $this->session->addMessage('message');
        $csrf = $this->session->getCsrf();

        $this->session->logOut();

        self::assertFalse($this->session->isUserLoggedIn());
        self::assertNull($this->session->getCurrentUsername());
        self::assertSame([], $this->session->getAndDeleteMessages());
        self::assertNotSame($csrf, $this->session->getCsrf());
    }

    public function testValidCsrf(): void
    {
        $csrf = $this->session->getCsrf();
        self::assertSame($csrf, new CsrfTransformer($this->session)->transformSubmittedData(['_csrf' => $csrf], []));
    }

    public function testInvalidCsrf(): void
    {
        foreach (['', 'wrong', ['array']] as $csrf) {
            self::assertEquals(
                new FormIssue(FormIssueCode::WrongCsrf, '_csrf'),
                new CsrfTransformer($this->session)->transformSubmittedData(['_csrf' => $csrf], []),
            );
        }
    }
}
