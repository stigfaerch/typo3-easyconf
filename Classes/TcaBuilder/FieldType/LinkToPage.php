<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

class LinkToPage extends AbstractFieldType
{
    protected array $allowedFileExtensions = [];

    public function allowedFileExtensions(array $allowedFileExtensions): self
    {
        $this->allowedFileExtensions = $allowedFileExtensions;
        return $this;
    }

    protected function generateConfig(): array
    {
        return ['type' => 'link', 'allowedTypes' => ['page']];
    }
}
