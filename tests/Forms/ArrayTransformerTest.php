<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use LMWF\Form\Defaults\SlugDefaultCallable;
use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;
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
        self::assertEquals(
            new FormIssue(FormIssueCode::WrongCsrf, '_csrf'),
            $this->createTransformerWithUnusedField()->transformSubmittedData(['_csrf' => 'wrong', 'field' => ''], []),
        );
    }

    public function testFieldsAreNotTransformedIfCsrfIsMissing(): void
    {
        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, '_csrf'),
            $this->createTransformerWithUnusedField()->transformSubmittedData(['field' => ''], []),
        );
    }

    public function testFormIsRefusedIfAFieldIsMalformed(): void
    {
        $transformer = new ArrayTransformer([
            'name' => new StringTransformer('name'),
            'other' => new StringTransformer('other'),
        ]);

        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, 'other'),
            $transformer->transformSubmittedData(['name' => 'value'], []),
        );
    }

    public function testNamedFormMustBeAnArray(): void
    {
        $transformer = new ArrayTransformer(['name' => new StringTransformer('name')], name: 'form');

        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, 'form'),
            $transformer->transformSubmittedData(['form' => 'text'], []),
        );
    }

    public function testDefaultSlug(): void
    {
        $transformer = new ArrayTransformer(
            ['title' => new StringTransformer('title'), 'slug' => new StringTransformer('slug')],
            fieldDefaults: ['slug' => new SlugDefaultCallable('title')],
        );

        foreach (['My title' => 'my-title', '!!!' => null, '' => null] as $title => $slug) {
            $formData = $transformer->transformSubmittedData(['title' => $title, 'slug' => ''], []);
            self::assertIsArray($formData);
            self::assertSame($slug, $formData['slug']);
        }
    }

    private function createTransformerWithUnusedField(): ArrayTransformer
    {
        $field = $this->createMock(IFormTransformer::class);
        $field->expects(self::never())->method('transformSubmittedData');
        return new ArrayTransformer(['field' => $field], new CsrfTransformer($this->session));
    }
}
