<?php

namespace App\Services;

use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\UnifiedDiffOutputBuilder;

class ManuscriptDiffService
{
    public function compareTexts(string $originalText, string $revisedText): string
    {
        // Kung gusto natin makita ang buong revised text nang walang tapon,
        // gamitin natin ang buong revised text bilang batayan, tapos i-highlight ang mga nadagdag.
        // O kaya ay i-render natin ang buong diff array nang may custom handler.
        
        $builder = new UnifiedDiffOutputBuilder("--- Original\n+++ Revised\n", true);
        $differ = new Differ($builder);

        $diffArray = $differ->diffToArray($originalText, $revisedText);

        $html = '<div class="space-y-1 font-mono text-xs leading-relaxed">';
        $html .= '<div class="text-emerald-700 px-3 py-1 font-bold bg-emerald-50/50">+++ Revised</div>';

        foreach ($diffArray as $chunk) {
            $text = $chunk[0];
            $type = $chunk[1]; // 0 = unchanged, 1 = added, -1 = removed
            $escaped = htmlspecialchars($text);

            if ($type === 0) {
                // Unchanged text - lalabas ang buong content ng document
                $html .= '<div class="text-gray-700 px-3 py-0.5 whitespace-pre-wrap break-words">' . $escaped . '</div>';
            } elseif ($type === 1) {
                // Added text (Green)
                $html .= '<div class="bg-emerald-50 text-emerald-800 px-3 py-0.5 whitespace-pre-wrap break-words font-semibold">+ ' . $escaped . '</div>';
            } elseif ($type === -1) {
                // Removed text (Red)
                $html .= '<div class="bg-red-50 text-red-800 line-through px-3 py-0.5 whitespace-pre-wrap break-words font-semibold">- ' . $escaped . '</div>';
            }
        }

        $html .= '</div>';

        return $html;
    }
}