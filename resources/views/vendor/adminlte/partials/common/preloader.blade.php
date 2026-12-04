@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

<div class="{{ $preloaderHelper->makePreloaderClasses() }}" style="{{ $preloaderHelper->makePreloaderStyle() }}">

    @hasSection('preloader')
        @yield('preloader')
    @else
        <img src="{{ asset(config('adminlte.preloader.img.path')) }}"
             class="src-logo {{ config('adminlte.preloader.img.effect') }}"
             alt="{{ config('adminlte.preloader.img.alt') }}"
             @if (config('adminlte.preloader.img.width')) width="{{ config('adminlte.preloader.img.width') }}" @endif
             @if (config('adminlte.preloader.img.height')) height="{{ config('adminlte.preloader.img.height') }}" @endif
             style="animation-iteration-count:infinite;">
    @endif

</div>
