<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class AnalysisResult
{
    /**
     * @param list<Suggestion> $suggestions
     * @param list<string>     $unanalyzed Relative paths Rector could not parse.
     * @param array<string, array<string, string>> $diffs file => rule => the diff behind that rule's suggestions.
     */
    public function __construct(
        public readonly array $suggestions,
        public readonly array $unanalyzed,
        public readonly array $diffs = [],
    ) {
    }
}
