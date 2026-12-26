<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

final readonly class StringModel extends AbstractModel implements ILengthModel, IScalarModel
{
    public ?IEnumConstraint $enumConstraint;

    public ?IUploadedImageConstraint $uploadedImageConstraint;

    #[\Override]
    public ?RangeConstraint $rangeConstraint;

    public ?RegexConstraint $regexConstraint;

    public function __construct(
        ?int $lowerLimit = null,
        ?int $upperLimit = null,
        ?string $regex = null,
        ?IEnumConstraint $enumConstraint = null,
        ?IUploadedImageConstraint $uploadedImageConstraint = null,
        bool $isNullable = false,
    ) {
        $this->rangeConstraint = (null === $lowerLimit && null === $upperLimit) ? null : new RangeConstraint($lowerLimit, $upperLimit);
        $this->regexConstraint = (null === $regex) ? null : new RegexConstraint($regex);
        $this->enumConstraint = $enumConstraint;
        $this->uploadedImageConstraint = $uploadedImageConstraint;
        parent::__construct($isNullable);
    }
}
