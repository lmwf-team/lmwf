<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use LMWF\Form\Exceptions\MissingInputException;
use LMWF\Form\Exceptions\WrongCsrfException;
use LMWF\Form\Transformer\ArrayTransformer;
use LMWF\Form\Transformer\CsrfTransformer;
use LMWF\Form\Transformer\IFormTransformer;
use LMWF\Form\Transformer\StringTransformer;
use LMWF\Session\SessionManager;
use LMWF\Session\Struct\SessionConf;
use PHPUnit\Framework\TestCase;

final class ArrayTransformerTest extends TestCase
{
    private SessionManager $session;

    #[\Override]
    protected function setUp(): void
    {
        $this->session = new SessionManager(new SessionConf(), []);
    }

    public function testValidCsrf(): void
    {
        $transformer = new ArrayTransformer(
            ['name' => new StringTransformer('name')],
            new CsrfTransformer($this->session),
        );

        self::assertSame(
            ['name' => 'value'],
            $transformer->transformSubmittedData(['_csrf' => $this->session->getCsrf(), 'name' => 'value'], []),
        );
    }

    /**
     * Transforming a field can have side effects (e.g. saving an image).
     */
    public function testFieldsAreNotTransformedIfCsrfIsWrong(): void
    {
        $this->expectException(WrongCsrfException::class);
        $this->createTransformerWithUnusedField()->transformSubmittedData(['_csrf' => 'wrong', 'field' => ''], []);
    }

    public function testFieldsAreNotTransformedIfCsrfIsMissing(): void
    {
        $this->expectException(MissingInputException::class);
        $this->createTransformerWithUnusedField()->transformSubmittedData(['field' => ''], []);
    }

    private function createTransformerWithUnusedField(): ArrayTransformer
    {
        $field = $this->createMock(IFormTransformer::class);
        $field->expects(self::never())->method('transformSubmittedData');
        return new ArrayTransformer(['field' => $field], new CsrfTransformer($this->session));
    }
}
