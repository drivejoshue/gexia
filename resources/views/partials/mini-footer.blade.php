@php
    $footerBrand = $footerBrand
        ?? (session('current_tenant_name') ?: config('app.name', 'Sistema'));

    $footerText = $footerText
        ?? 'Seguimiento del expediente del solicitante';

    $footerSignature = $footerSignature
        ?? 'Desarrollado por SysApp';

    $footerLinks = $footerLinks ?? [
        // [
        //     'label' => 'Soporte',
        //     'url' => route('support.index'),
        //     'target' => '_self',
        // ],
        // [
        //     'label' => 'Contacto',
        //     'url' => 'mailto:soporte@tudominio.com',
        //     'target' => '_blank',
        // ],
    ];
@endphp

<footer class="mini-footer mt-4">
    <div class="mini-footer__inner">
        <div class="mini-footer__main">
            <span class="mini-footer__brand">{{ $footerBrand }}</span>
            <span class="mini-footer__dot">·</span>
            <span class="mini-footer__text">{{ $footerText }}</span>
        </div>

        <div class="mini-footer__side">
            @if(!empty($footerLinks))
                <nav class="mini-footer__links" aria-label="Enlaces del pie de página">
                    @foreach($footerLinks as $link)
                        <a
                            href="{{ $link['url'] ?? '#' }}"
                            target="{{ $link['target'] ?? '_self' }}"
                            class="mini-footer__link"
                        >
                            {{ $link['label'] ?? 'Enlace' }}
                        </a>
                    @endforeach
                </nav>
            @endif

            <span class="mini-footer__signature">{{ $footerSignature }}</span>
        </div>
    </div>
</footer>