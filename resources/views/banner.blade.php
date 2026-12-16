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
                    {{ __('cookie-consent::cookie-consent.text') }}
                    @if ($policy)
                        <a href="{{ $policy }}">{{ $policyLabel }}</a>
                    @endif
                </p>
                <div class="cookie-consent__actions">
                    @if ($livewire)
                        <button type="button" class="cookie-consent__choice" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                    @else
                        <button type="submit" class="cookie-consent__choice" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                    @endif
                    <button type="button" class="cookie-consent__settings" aria-expanded="false" aria-controls="cookie-consent-settings">{{ __('cookie-consent::cookie-consent.settings') }}</button>
                    @if ($livewire)
                        <button type="button" class="cookie-consent__choice" wire:click="acceptAll">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                    @else
                        <button type="submit" class="cookie-consent__choice" name="action" value="accept_all">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                    @endif
                </div>
            </div>
            <div id="cookie-consent-settings" class="cookie-consent__details" hidden @if ($livewire) wire:ignore.self @endif>
                <div class="cookie-consent__categories">
                @foreach ($categories as $category)
                    @php
                        $on = $consent?->isGranted($category->key) ?? $category->required;
                    @endphp
                    <fieldset class="cookie-consent__category">
                        <label class="cookie-consent__label" for="cookie-consent-{{ $category->key }}">
                            <input
                                id="cookie-consent-{{ $category->key }}"
                                type="checkbox"
                                name="categories[{{ $category->key }}]"
                                value="1"
                                @if ($livewire) wire:model="selected.{{ $category->key }}" @endif
                                @checked($on)
                                @disabled($category->required)
                            >
                            <span>{{ $category->title }}</span>
                        </label>
                        <p>{{ $category->description }}</p>
                        @php
                            $categoryServices = $services[$category->key] ?? [];
                            $builtinCookies = $category->key === 'necessary' ? $necessaryCookies : [];
                        @endphp
                        @if ($categoryServices !== [] || $builtinCookies !== [])
                            <ul>
                                @foreach ($builtinCookies as $cookie)
                                    <li>
                                        <span>{{ $cookie['name'] }}</span>
                                        <span>{{ $cookie['description'] }}</span>
                                        <span>{{ $cookie['duration'] }}</span>
                                    </li>
                                @endforeach
                                @foreach ($categoryServices as $service)
                                    @php
                                        $serviceCookies = $service->cookies();
                                        $asCookieRows = $category->key === 'necessary'
                                            && $serviceCookies !== []
                                            && $service->vendor() === ''
                                            && $service->policyUrl() === null;
                                    @endphp
                                    @if ($asCookieRows)
                                        @foreach ($serviceCookies as $cookie)
                                            <li>
                                                <span>{{ $cookie['name'] }}</span>
                                                @if (($cookie['description'] ?? '') !== '')
                                                    <span>{{ $cookie['description'] }}</span>
                                                @endif
                                                <span>{{ \SloukaPetr\CookieConsent\CookieDuration::translate($cookie['duration']) }}</span>
                                            </li>
                                        @endforeach
                                    @else
                                        <li>
                                            <span>{{ $service->name() }}</span>
                                            @if ($service->description() !== '')
                                                <span>{{ $service->description() }}</span>
                                            @endif
                                            @if ($service->vendor() !== '')
                                                <span>{{ $service->vendor() }}</span>
                                            @endif
                                            @if ($service->policyUrl())
                                                <a href="{{ $service->policyUrl() }}">{{ __('cookie-consent::cookie-consent.vendor_policy') }}</a>
                                            @endif
                                            @foreach ($serviceCookies as $cookie)
                                                <span>{{ $cookie['name'] }} ({{ \SloukaPetr\CookieConsent\CookieDuration::translate($cookie['duration']) }})</span>
                                                @if (($cookie['description'] ?? '') !== '')
                                                    <span>{{ $cookie['description'] }}</span>
                                                @endif
                                            @endforeach
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </fieldset>
                @endforeach
                </div>
                <div class="cookie-consent__footer">
                    @if ($livewire)
                        <button type="button" class="cookie-consent__choice" wire:click="rejectAll">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                        <button type="button" class="cookie-consent__choice" wire:click="acceptAll">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        <button type="submit" class="cookie-consent__choice">{{ __('cookie-consent::cookie-consent.save') }}</button>
                    @else
                        <button type="submit" class="cookie-consent__choice" name="action" value="reject_all">{{ __('cookie-consent::cookie-consent.reject') }}</button>
                        <button type="submit" class="cookie-consent__choice" name="action" value="accept_all">{{ __('cookie-consent::cookie-consent.accept') }}</button>
                        <button type="submit" class="cookie-consent__choice" name="action" value="save">{{ __('cookie-consent::cookie-consent.save') }}</button>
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
