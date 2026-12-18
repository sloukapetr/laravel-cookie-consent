<a href="{{ route('cookie-consent.settings') }}" data-cookie-consent-open>{{ $slot->isEmpty() ? __('cookie-consent::cookie-consent.settings_link') : $slot }}</a>
