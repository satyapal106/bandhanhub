@foreach($profiles as $profile)
    @include('pages.partials.home_profile_card', [
        'cardUser' => $profile,
        'index' => $loop->index,
        'useReveal' => false,
    ])
@endforeach
