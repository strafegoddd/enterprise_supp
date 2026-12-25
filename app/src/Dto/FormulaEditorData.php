<?php

declare(strict_types=1);

namespace App\Dto;

final class FormulaEditorData
{
    public string $name = '';
    public string $expression = '';
    public ?string $resultUnit = null;
    public array $attributeIds = [];
}
