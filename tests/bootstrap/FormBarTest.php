<?php

declare(strict_types=1);

namespace NumenCode\Fundamentals\Tests\Bootstrap;

use Backend\Classes\Controller;
use Backend\Widgets\Form;
use NumenCode\Fundamentals\Bootstrap\FormBar;
use NumenCode\Fundamentals\Tests\Fixtures\Models\TestGallery;
use NumenCode\Fundamentals\Tests\FundamentalsTestCase;
use Winter\Translate\Models\Locale;

class FormBarTest extends FundamentalsTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->loadTranslate();
        $this->createFixtureTables();
    }

    protected function makeForm(string $actions, string $context = 'update'): Form
    {
        $controller = new class () extends Controller {
            public string $actions = '';

            public function formBarActions(Form $form): string
            {
                return $this->actions;
            }
        };
        $controller->actions = $actions;

        $form = new Form($controller, [
            'model'     => new TestGallery(['title' => 'Gallery']),
            'arrayName' => 'TestGallery',
            'context'   => $context,
            'fields'    => ['title' => ['label' => 'Title', 'type' => 'text']],
        ]);
        $form->bindToController();

        return $form;
    }

    public function testControllerActionsAreShownBeforeTheLanguageSelector(): void
    {
        $form = $this->makeForm('<button id="my-action">Go</button>');
        $html = $form->render();

        $this->assertSame(FormBar::FIELD, array_key_first($form->getFields()));
        $this->assertStringContainsString('<button id="my-action">Go</button>', $html);
        $this->assertGreaterThan(strpos($html, 'my-action'), strpos($html, 'data-translate-locale'));
    }

    public function testActionsWorkWithoutALanguageSelector(): void
    {
        Locale::where('code', 'sl')->update(['is_enabled' => false]);
        Locale::clearCache();

        $html = $this->makeForm('<button id="my-action">Go</button>')->render();

        $this->assertStringContainsString('my-action', $html);
        $this->assertStringNotContainsString('numencode-translate-selector', $html);

        $this->assertArrayNotHasKey(FormBar::FIELD, $this->makeForm('')->getFields(), 'Nothing to show');
    }

    public function testPreviewsHaveNoBar(): void
    {
        $this->assertArrayNotHasKey(FormBar::FIELD, $this->makeForm('<button>Go</button>', 'preview')->getFields());
    }
}
