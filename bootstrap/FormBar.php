<?php

declare(strict_types=1);

namespace NumenCode\Fundamentals\Bootstrap;

use Backend\Widgets\Form;
use Event;
use Winter\Storm\Database\Model;

/**
 * The bar at the top of a backend form, with the language selector of translatable forms (see TranslateIntegration)
 * and the controller's own actions.
 *
 * A controller adds actions (e.g. a "Duplicate" button) with a formBarActions() method that returns their HTML, or an
 * empty string for a form without actions:
 *
 *     public function formBarActions(Form $form): string
 *     {
 *         return $form->getContext() === 'update' ? $this->makePartial('form_bar_actions') : '';
 *     }
 *
 * When the form starts with a full-width text field, the bar shares the row of its label.
 */
class FormBar
{
    public const FIELD = '_numencode_translate_selector';

    public function init(): void
    {
        Event::listen('backend.form.extendFieldsBefore', function (Form $form) {
            $this->addTo($form);
        });
    }

    /**
     * Adds the bar to top-level forms that have a language selector or actions.
     */
    protected function addTo(Form $form): void
    {
        if ($form->isNested || $form->getContext() === 'preview' || !$form->model instanceof Model) {
            return;
        }

        $hasSelector = TranslateIntegration::needsLanguageSelector($form->model);
        $actions = $this->actions($form);

        if (!$hasSelector && $actions === '') {
            return;
        }

        // Prepended to the field definitions, so it is the first field of the form
        $form->fields = [
            self::FIELD => [
                'type'             => 'partial',
                'path'             => '$/numencode/fundamentals/partials/_form_bar.htm',
                'span'             => 'full',
                'cssClass'         => 'translatable-selector-field',
                'languageSelector' => $hasSelector,
                'actions'          => $actions,
            ],
        ] + (array) $form->fields;
    }

    protected function actions(Form $form): string
    {
        $controller = $form->getController();

        return $controller->methodExists('formBarActions') ? trim((string) $controller->formBarActions($form)) : '';
    }
}
