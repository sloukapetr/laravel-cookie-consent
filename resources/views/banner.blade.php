    <div
        class="cookie-consent"
        role="region"
        aria-label="{{ __('cookie-consent::cookie-consent.region') }}"
        @if ($hidden) hidden @endif
        @if ($livewire) wire:ignore.self @endif
        @if (is_string(config('cookie-consent.banner.theme')) && config('cookie-consent.banner.theme') !== '') data-cookie-consent-theme="{{ config('cookie-consent.banner.theme') }}" @endif
    >
        <form class="cookie-consent__form" method="post" action="{{ $action }}" @if ($livewire) wire:submit.prevent="save" @endif>
            @csrf
            <div class="cookie-consent__summary">
                <h2 class="cookie-consent__title">{{ __('cookie-consent::cookie-consent.title', ['name' => $site->name !== '' ? $site->name : __('cookie-consent::cookie-consent.this_site')]) }}</h2>
                <p class="cookie-consent__text">
                    {{ $intro }}
                    @if ($policy)
                        <a href="{{ $policy }}">{{ $policyLabel }}</a>
                    @endif
                </p>
                <div class="cookie-consent__actions">
                    @if ($hasOptionalCategories)
                        @if ($livewire)
                            <button type="button" class="cookie-consent__choice cookie-consent__reject" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__choice cookie-consent__reject" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                        @endif
                    @else
                        @if ($livewire)
                            <button type="button" class="cookie-consent__settings" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.close') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__settings" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.close') }}</button>
                        @endif
                    @endif
                    <button type="button" class="cookie-consent__settings cookie-consent__open" aria-expanded="false" aria-controls="cookie-consent-settings">{{ __('cookie-consent::cookie-consent.settings') }}</button>
                    @if ($hasOptionalCategories)
                        @if ($livewire)
                            <button type="button" class="cookie-consent__choice cookie-consent__accept" wire:click="acceptAll">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__choice cookie-consent__accept" name="action" value="accept_all">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        @endif
                    @else
                        @if ($livewire)
                            <button type="button" class="cookie-consent__choice cookie-consent__accept" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.acknowledge') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__choice cookie-consent__accept" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.acknowledge') }}</button>
                        @endif
                    @endif
                </div>
            </div>
            <div id="cookie-consent-settings" class="cookie-consent__details" hidden @if ($livewire) wire:ignore.self @endif>
                <div class="cookie-consent__panel-bar">
                    <button type="button" class="cookie-consent__close" data-cookie-consent-close aria-label="{{ __('cookie-consent::cookie-consent.close_settings') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="cookie-consent__categories">
                @foreach ($categories as $category)
                    @php
                        $on = $consent?->isGranted($category->key) ?? $category->required;
                        $categoryServices = $services[$category->key] ?? [];
                        $builtinCookies = $category->key === 'necessary' ? $necessaryCookies : [];
                        $rows = [];

                        foreach ($builtinCookies as $cookie) {
                            $rows[] = [
                                'name' => $cookie['name'],
                                'purpose' => $cookie['description'],
                                'provider' => __('cookie-consent::cookie-consent.first_party'),
                                'duration' => $cookie['duration'],
                                'policy' => null,
                            ];
                        }

                        foreach ($categoryServices as $service) {
                            $serviceCookies = $service->cookies();
                            $asCookieRows = $category->key === 'necessary'
                                && $serviceCookies !== []
                                && $service->vendor() === ''
                                && $service->policyUrl() === null;

                            if ($asCookieRows) {
                                foreach ($serviceCookies as $cookie) {
                                    $rows[] = [
                                        'name' => $cookie['name'],
                                        'purpose' => (string) ($cookie['description'] ?? ''),
                                        'provider' => __('cookie-consent::cookie-consent.first_party'),
                                        'duration' => \SloukaPetr\CookieConsent\CookieDuration::translate((string) ($cookie['duration'] ?? '')),
                                        'policy' => null,
                                    ];
                                }

                                continue;
                            }

                            if ($serviceCookies === []) {
                                $rows[] = [
                                    'name' => $service->name(),
                                    'purpose' => $service->description(),
                                    'provider' => $service->vendor(),
                                    'duration' => '',
                                    'policy' => $service->policyUrl(),
                                ];

                                continue;
                            }

                            foreach ($serviceCookies as $index => $cookie) {
                                $purpose = (string) ($cookie['description'] ?? '');

                                $rows[] = [
                                    'name' => $cookie['name'],
                                    'purpose' => $purpose !== '' ? $purpose : $service->description(),
                                    'provider' => $service->vendor() !== '' ? $service->vendor() : $service->name(),
                                    'duration' => \SloukaPetr\CookieConsent\CookieDuration::translate((string) ($cookie['duration'] ?? '')),
                                    'policy' => $index === 0 ? $service->policyUrl() : null,
                                ];
                            }
                        }
                    @endphp
                    <fieldset class="cookie-consent__category">
                        <div class="cookie-consent__category-head">
                            <div class="cookie-consent__category-heading">
                                <span class="cookie-consent__category-title" id="cookie-consent-label-{{ $category->key }}">{{ $category->title }}</span>
                                @if ($category->required)
                                    <svg class="cookie-consent__lock" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
                                        <path fill="currentColor" d="M8 1.5a3 3 0 0 0-3 3V6H4a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1V4.5a3 3 0 0 0-3-3zm-1.5 4.5V4.5a1.5 1.5 0 0 1 3 0V6h-3z"/>
                                    </svg>
                                @endif
                            </div>
                            <label class="cookie-consent__switch">
                                <input
                                    id="cookie-consent-{{ $category->key }}"
                                    type="checkbox"
                                    name="categories[{{ $category->key }}]"
                                    value="1"
                                    aria-labelledby="cookie-consent-label-{{ $category->key }}"
                                    @if ($livewire) wire:model="selected.{{ $category->key }}" @endif
                                    @checked($on)
                                    @disabled($category->required)
                                >
                                <span class="cookie-consent__switch-track" aria-hidden="true"></span>
                            </label>
                        </div>
                        <p>{{ $category->description }}</p>
                        @if ($rows !== [])
                            <details class="cookie-consent__services">
                                <summary>{{ __('cookie-consent::cookie-consent.services') }}</summary>
                                <ul>
                                    <li class="cookie-consent__cookie cookie-consent__cookie-head" aria-hidden="true">
                                        <span>{{ __('cookie-consent::cookie-consent.cookie_name') }}</span>
                                        <span>{{ __('cookie-consent::cookie-consent.cookie_purpose') }}</span>
                                        <span>{{ __('cookie-consent::cookie-consent.cookie_provider') }}</span>
                                        <span>{{ __('cookie-consent::cookie-consent.cookie_duration') }}</span>
                                    </li>
                                    @foreach ($rows as $row)
                                        <li class="cookie-consent__cookie">
                                            <span class="cookie-consent__cookie-name"><span class="cookie-consent__cookie-key">{{ __('cookie-consent::cookie-consent.cookie_name') }}</span>{{ $row['name'] }}</span>
                                            <span class="cookie-consent__cookie-purpose"><span class="cookie-consent__cookie-key">{{ __('cookie-consent::cookie-consent.cookie_purpose') }}</span>{{ $row['purpose'] }}</span>
                                            <span class="cookie-consent__cookie-provider"><span class="cookie-consent__cookie-key">{{ __('cookie-consent::cookie-consent.cookie_provider') }}</span>{{ $row['provider'] }}
                                                @if ($row['policy'])
                                                    <a href="{{ $row['policy'] }}">{{ __('cookie-consent::cookie-consent.vendor_policy') }}</a>
                                                @endif
                                            </span>
                                            <span class="cookie-consent__cookie-duration"><span class="cookie-consent__cookie-key">{{ __('cookie-consent::cookie-consent.cookie_duration') }}</span>{{ $row['duration'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </fieldset>
                @endforeach
                </div>
                <div class="cookie-consent__footer">
                    @if ($livewire)
                        <button type="submit" class="cookie-consent__settings cookie-consent__save">{{ __('cookie-consent::cookie-consent.save') }}</button>
                    @else
                        <button type="submit" class="cookie-consent__settings cookie-consent__save" name="action" value="save">{{ __('cookie-consent::cookie-consent.save') }}</button>
                    @endif
                    @if ($hasOptionalCategories)
                        @if ($livewire)
                            <button type="button" class="cookie-consent__choice cookie-consent__reject" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                            <button type="button" class="cookie-consent__choice cookie-consent__accept" wire:click="acceptAll">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__choice cookie-consent__reject" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                            <button type="submit" class="cookie-consent__choice cookie-consent__accept" name="action" value="accept_all">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        @endif
                    @else
                        @if ($livewire)
                            <button type="button" class="cookie-consent__settings cookie-consent__dismiss" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.close') }}</button>
                            <button type="button" class="cookie-consent__choice cookie-consent__accept" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.acknowledge') }}</button>
                        @else
                            <button type="submit" class="cookie-consent__settings cookie-consent__dismiss" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.close') }}</button>
                            <button type="submit" class="cookie-consent__choice cookie-consent__accept" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.acknowledge') }}</button>
                        @endif
                    @endif
                </div>
            </div>
            <p class="cookie-consent__error" hidden>{{ __('cookie-consent::cookie-consent.error') }}</p>
        </form>
        <noscript><style>.cookie-consent__details,.cookie-consent__details[hidden]{display:flex}.cookie-consent__actions{display:none}</style></noscript>
    </div>
{!! $bodies !!}
<script type="application/json" id="cookie-consent-config" @if ($nonce) nonce="{{ $nonce }}" @endif data-navigate-once>{!! json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
{!! $events !!}
{!! $javascript !!}
