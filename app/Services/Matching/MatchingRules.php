<?php

namespace App\Services\Matching;

class MatchingRules
{
    /**
     * Hard filters that trigger immediate match disqualification if failed when priority is MUST_HAVE or hard rules apply.
     */
    public const HARD_FILTERS = [
        'gender',
    ];

    public const PRIORITY_MUST_HAVE    = 'must_have';
    public const PRIORITY_PREFERRED    = 'preferred';
    public const PRIORITY_DOESNT_MATTER = 'doesnt_matter';

    /**
     * Standard weight configuration per matching category.
     */
    public const CATEGORY_WEIGHTS = [
        'age'            => 15,
        'religion'       => 15,
        'community'      => 10,
        'location'       => 15,
        'marital_status' => 10,
        'education'      => 10,
        'occupation'     => 5,
        'height'         => 10,
        'lifestyle'      => 10,
        'family'         => 5,
        'verification'   => 5,
    ];
}
