<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Profile Completion Weights
    |--------------------------------------------------------------------------
    |
    | Configuration weights assigned to each section of a user's profile
    | for computing the completion percentage. Total equals 100%.
    |
    */

    'completion_weights' => [
        'basic'               => 25,
        'education_career'    => 20,
        'family_lifestyle'    => 20,
        'partner_preferences' => 20,
        'photo'               => 10,
        'verification'        => 5,
    ],

];
