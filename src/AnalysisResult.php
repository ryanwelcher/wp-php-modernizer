<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class AnalysisResult
{
    /**
     * @param list<Suggestion> $suggestions
     * @param list<string>     $unanalyzed Relative paths Rector could not parse.
     */
    public function __construct(
        public readonly array $suggestions,
        public readonly array $unanalyzed,
    ) {
    }
}
