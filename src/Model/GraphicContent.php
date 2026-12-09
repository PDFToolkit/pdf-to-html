<?php

declare(strict_types=1);

namespace PDF\Html\Model;

final readonly class GraphicContent implements SourceNode
{
    /**
     * @param null|array{float, float, float, float} $bounds Physical bounds of a painted image that could not be
     *     converted natively, clipped to its container; the default viewport when the image is rendered.
     */
    public function __construct(public string $kind, public string $instructions, public float $widthPoints = 0, public float $heightPoints = 0, public ?int $page = null, public ?GraphicProgram $source = null, public ?array $bounds = null)
    {
    }
}
