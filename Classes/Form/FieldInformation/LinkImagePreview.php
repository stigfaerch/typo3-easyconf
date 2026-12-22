<?php

declare(strict_types=1);

/*
 * This file is part of the composer package buepro/typo3-easyconf.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Buepro\Easyconf\Form\FieldInformation;

use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\ProcessedFile;

/**
 * Shows a preview for a link field pointing to an image file (e.g. `t3://file?uid=1`).
 */
class LinkImagePreview extends AbstractNode
{
    protected const PROCESSED_EXTENSIONS = ['gif', 'jpg', 'jpeg', 'tif', 'tiff', 'bmp', 'png', 'webp'];

    public function __construct(private readonly LinkService $linkService)
    {
    }

    public function render(): array
    {
        $value = (string)($this->data['parameterArray']['itemFormElValue'] ?? '');
        if ($value === '') {
            return ['html' => ''];
        }
        try {
            $file = $this->linkService->resolve($value)['file'] ?? null;
            $url = $file instanceof FileInterface ? $this->getPreviewUrl($file) : null;
        } catch (\Throwable) {
            // The linked file might not exist anymore
            $url = null;
        }
        if ($url === null || $url === '') {
            return ['html' => ''];
        }
        return [
            'html' => sprintf(
                '<div class="col-md-12"><img src="%s" alt="" style="max-width: 450px; max-height: 300px; ' .
                'background-color: #bbbbbb; object-fit: contain;"></div>',
                htmlspecialchars($url)
            ),
        ];
    }

    protected function getPreviewUrl(FileInterface $file): ?string
    {
        $extension = strtolower($file->getExtension());
        if ($extension === 'svg') {
            return $file->getPublicUrl();
        }
        if (in_array($extension, self::PROCESSED_EXTENSIONS, true) && method_exists($file, 'process')) {
            return $file->process(ProcessedFile::CONTEXT_IMAGECROPSCALEMASK, [
                'maxWidth' => 450,
                'maxHeight' => 300,
            ])->getPublicUrl();
        }
        return null;
    }
}
