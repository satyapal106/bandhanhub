<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\Community;
use App\Models\Religion;

class CommunityBelongsToReligion implements ValidationRule
{
    /**
     * @param  mixed  $religionInput  Religion ID(s) or Religion name(s)
     */
    public function __construct(
        protected mixed $religionInput
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value  community_id(s)
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Allow null/empty community if optional
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return;
        }

        // Handle single or array community values
        $communityIds = is_array($value) ? $value : [$value];

        if (empty($this->religionInput)) {
            $fail("A religion must be selected for the chosen community.");
            return;
        }

        // Normalize religion input to array of strings/integers
        $relInputs = is_array($this->religionInput) ? $this->religionInput : [$this->religionInput];
        $relInputs = array_values(array_filter($relInputs));

        if (empty($relInputs)) {
            $fail("A religion must be selected for the chosen community.");
            return;
        }

        $numericIds = array_filter($relInputs, fn($val) => is_numeric($val));
        $stringNames = array_filter($relInputs, fn($val) => !is_numeric($val));

        $validReligionIds = Religion::where(function ($q) use ($numericIds, $stringNames) {
            if (!empty($numericIds)) {
                $q->whereIn('id', $numericIds);
            }
            if (!empty($stringNames)) {
                $q->orWhereIn('name', $stringNames);
            }
        })->pluck('id')->map(fn($id) => (int)$id)->all();

        if (empty($validReligionIds)) {
            $fail("The selected religion does not exist.");
            return;
        }

        foreach ($communityIds as $cId) {
            $community = Community::find($cId);
            if (!$community) {
                $fail("The selected community does not exist.");
                return;
            }

            if (!in_array((int)$community->religion_id, $validReligionIds, true)) {
                $fail("The selected community does not belong to the selected religion.");
                return;
            }
        }
    }
}
