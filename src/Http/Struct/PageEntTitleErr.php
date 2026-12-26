<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use LMWF\Http\Enum\FormatErr;

final readonly class PageEntTitleErr
{
    public function __construct(
        public FormatErr $formatErr,
    ) {
    }
}
