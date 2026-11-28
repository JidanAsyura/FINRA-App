<?php

namespace App\Services;

use App\Models\TransactionCategory;

class FinraCategorizerService
{
    /**
     * Infer the best matching category from transaction description and type.
     */
    public function inferCategory(string $description, string $type = 'expense'): ?TransactionCategory
    {
        $cleanDesc = strtolower(trim($description));
        if (empty($cleanDesc)) {
            return null;
        }

        $categories = TransactionCategory::where('type', $type)->get();

        foreach ($categories as $cat) {
            if ($cat->keywords) {
                $keywords = array_map('trim', explode(',', strtolower($cat->keywords)));
                foreach ($keywords as $kw) {
                    if (! empty($kw) && str_contains($cleanDesc, $kw)) {
                        return $cat;
                    }
                }
            }

            // Also check name match
            if (str_contains($cleanDesc, strtolower($cat->name))) {
                return $cat;
            }
        }

        // Return first default category if none matched
        return $categories->first();
    }
}
