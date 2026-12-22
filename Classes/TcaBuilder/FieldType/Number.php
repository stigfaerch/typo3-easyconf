<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\TcaBuilder\FieldType;

class Number extends AbstractFieldType
{
    protected ?int $rangeStart = null;
    protected ?int $rangeEnd = null;
    protected bool $slider = false;
    protected ?int $sliderStep = 1;
    protected ?int $sliderWidth = 200;
    protected bool $nullable = false;

    public function range(int $start, int $end): self
    {
        $this->rangeStart = $start;
        $this->rangeEnd = $end;
        return $this;
    }

    public function slider(bool $enabled = true): self
    {
        $this->slider = $enabled;
        return $this;
    }

    public function sliderStep(int $step): self
    {
        $this->sliderStep = $step;
        return $this;
    }

    public function sliderWidth(int $width): self
    {
        $this->sliderWidth = $width;
        return $this;
    }

    /**
     * Allows an empty value. Use it when an empty constant has a meaning (e.g. "use the default"), because
     * without it an empty field is saved as 0.
     */
    public function nullable(bool $nullable = true): self
    {
        $this->nullable = $nullable;
        return $this;
    }

    public function generateConfig(): array
    {
        $config = parent::getConfig();
        $config['type'] = 'number';
        if ($this->nullable) {
            $config['nullable'] = true;
        }
        if ($this->rangeStart !== null && $this->rangeEnd !== null) {
            $config['range'] = [
                'lower' => $this->rangeStart,
                'upper' => $this->rangeEnd,
            ];
        }
        if ($this->slider) {
            $config['slider']['step'] = $this->sliderStep ?? 1;
            $config['slider']['width'] = $this->sliderWidth ?? 100;
        }
        return $config;
    }
}
