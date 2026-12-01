@extends('layouts.store')

@section('title', 'El Pirry - Comidas Rápidas')
@section('body_class', 'home-page')

@section('content')

@php
  /*
   * IMÁGENES DEL INICIO
   * -------------------------------------------------------------
   * Cada imagen usa, en este orden:
   *   1) Un archivo propio en  public/images/home/{clave}.jpg|jpeg|png|webp
   *   2) La foto de respaldo (Unsplash) definida abajo.
   * Para usar fotos reales del negocio basta con copiarlas a
   * public/images/home/ con el nombre de la clave (ej. hero-1.jpg).
   * Si una imagen no carga, la página sigue viéndose bien (fondo + emoji).
   */
  $unsplash = fn (string $id, int $w = 1400) => "https://images.unsplash.com/{$id}?auto=format&fit=crop&w={$w}&q=75";

  $foto = function (string $clave, string $remota) {
      foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
          if (file_exists(public_path("images/home/{$clave}.{$ext}"))) {
              return asset("images/home/{$clave}.{$ext}");
          }
      }
      return $remota;
  };

  $imgHero = [
      $foto('hero-1', $unsplash('photo-1550547660-d9450f859349', 1800)),
      $foto('hero-2', $unsplash('photo-1568901346375-23c9450c58cd', 1800)),
      $foto('hero-3', $unsplash('photo-1561758033-d89a9ad46330', 1800)),
  ];

  $categorias = [
      ['nombre' => 'Salchipapas',  'emoji' => '🍟', 'desc' => 'Crocantes y bien cargadas', 'img' => $foto('cat-salchipapas',  $unsplash('photo-1541214113241-21578d2d9b62', 700))],
      ['nombre' => 'Hamburguesas', 'emoji' => '🍔', 'desc' => 'Jugosas, a tu gusto',       'img' => $foto('cat-hamburguesas', $unsplash('photo-1571091718767-18b5b1457add', 700))],
      ['nombre' => 'Perros',       'emoji' => '🌭', 'desc' => 'Clásicos de la casa',        'img' => $foto('cat-perros',       $unsplash('photo-1612392062631-94dd858cba88', 700))],
      ['nombre' => 'Picadas',      'emoji' => '🥩', 'desc' => 'Para compartir',             'img' => $foto('cat-picadas',      $unsplash('photo-1544025162-d76694265947', 700))],
      ['nombre' => 'Pirrypollo',   'emoji' => '🍗', 'desc' => 'Pollo con mucho sabor',      'img' => $foto('cat-pirrypollo',   $unsplash('photo-1562967914-608f82629710', 700))],
      ['nombre' => 'Tociqueso',    'emoji' => '🧀', 'desc' => 'Queso y tocineta',           'img' => $foto('cat-tociqueso',    $unsplash('photo-1586190848861-99aa4a171e90', 700))],
  ];

  $imgNosotros = $foto('nosotros', $unsplash('photo-1555396273-367ea4eb4db5', 1100));
@endphp

{{-- ============================================================
     HERO — carrusel de fondo, palabra rotativa y tarjetas flotantes
     ============================================================ --}}
<section class="hp-hero" id="inicio">
  <div class="hp-hero-slides" aria-hidden="true">
    @foreach($imgHero as $i => $src)
      <div class="hp-slide {{ $i === 0 ? 'is-active' : '' }}">
        <img src="{{ $src }}" alt="" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif onerror="this.remove()">
      </div>
    @endforeach
  </div>
  <div class="hp-hero-overlay" aria-hidden="true"></div>
  <span class="hp-blob hp-blob-1" aria-hidden="true"></span>
  <span class="hp-blob hp-blob-2" aria-hidden="true"></span>

  <div class="hp-container hp-hero-grid">
    <div class="hp-hero-text">
      <span class="hp-eyebrow" data-reveal>🔥 Comidas rápidas en Guayabal</span>
      <h1 data-reveal data-delay="1">
        ¡Sabor y calidad<br>en cada bocado!
      </h1>
      <p class="hp-hero-rotor" data-reveal data-delay="2">
        Las mejores
        <span class="hp-rotor" id="hpRotor" data-words='["salchipapas","hamburguesas","perros","picadas"]'>salchipapas</span>
        de todo Guayabal.
      </p>
      <p class="hp-hero-lead" data-reveal data-delay="2">
        En El Pirry preparamos las mejores salchipapas y hamburguesas de todo Guayabal.
      </p>
      <div class="hp-hero-buttons" data-reveal data-delay="3">
        <a href="#Productos" class="hp-btn hp-btn-primary">Ver Menú Completo <span aria-hidden="true">→</span></a>
        <a href="#" onclick="verCarrito(); return false;" class="hp-btn hp-btn-ghost">🛒 Mi Pedido</a>
      </div>
      <ul class="hp-hero-mini" data-reveal data-delay="4">
        <li><strong>4.9</strong> ⭐ rating</li>
        <li><strong>15k+</strong> clientes felices</li>
        <li><strong>8+</strong> años de sabor</li>
      </ul>
    </div>

    <div class="hp-hero-visual" aria-hidden="true">
      <div class="hp-float hp-float-1" data-depth="18">
        <span class="hp-float-emoji">🍔</span>
        <div><strong>Hamburguesas</strong><small>Jugosas y a tu gusto</small></div>
      </div>
      <div class="hp-float hp-float-2" data-depth="-14">
        <span class="hp-float-emoji">🍟</span>
        <div><strong>Salchipapas</strong><small>Las favoritas de Guayabal</small></div>
      </div>
      <div class="hp-float hp-float-3" data-depth="10">
        <span class="hp-float-emoji">📦</span>
        <div><strong>Sigue tu pedido</strong><small>Desde "Mis pedidos"</small></div>
      </div>
    </div>
  </div>

  <div class="hp-hero-controls">
    <div class="hp-dots" role="tablist" aria-label="Imágenes del inicio">
      @foreach($imgHero as $i => $src)
        <button type="button" class="hp-dot {{ $i === 0 ? 'is-active' : '' }}" data-slide="{{ $i }}" aria-label="Imagen {{ $i + 1 }}"></button>
      @endforeach
    </div>
    <a href="#categorias" class="hp-scroll" aria-label="Bajar">
      <span class="hp-scroll-mouse"><i></i></span>
    </a>
  </div>
</section>

{{-- ============================================================
     CINTA ANIMADA
     ============================================================ --}}
<div class="hp-marquee-wrap" aria-hidden="true">
<div class="hp-marquee">
  <div class="hp-marquee-track">
    @for($r = 0; $r < 2; $r++)
      <div class="hp-marquee-group">
        <span>🍟 Salchipapas</span><span>🍔 Hamburguesas</span><span>🌭 Perros</span>
        <span>🥩 Picadas</span><span>🍗 Pirrypollo</span><span>🧀 Tociqueso</span><span>🥤 Bebidas</span>
      </div>
    @endfor
  </div>
</div>
</div>

{{-- ============================================================
     ELIGE TU ANTOJO — atajo que activa el filtro del menú (Vue)
     ============================================================ --}}
<section class="hp-section hp-categorias" id="categorias">
  <div class="hp-container">
    <header class="hp-head" data-reveal>
      <span class="hp-kicker">Nuestro menú</span>
      <h2>Elige tu <span>antojo</span></h2>
      <p>Toca una categoría y te llevamos directo a los productos.</p>
    </header>

    <div class="hp-cat-grid">
      @foreach($categorias as $i => $c)
        <button type="button" class="hp-cat" data-categoria="{{ $c['nombre'] }}" data-reveal data-delay="{{ ($i % 3) + 1 }}">
          <span class="hp-cat-media">
            <span class="hp-cat-emoji" aria-hidden="true">{{ $c['emoji'] }}</span>
            <img src="{{ $c['img'] }}" alt="" loading="lazy" onerror="this.remove()">
          </span>
          <span class="hp-cat-info">
            <strong>{{ $c['nombre'] }}</strong>
            <small>{{ $c['desc'] }}</small>
          </span>
          <span class="hp-cat-go" aria-hidden="true">→</span>
        </button>
      @endforeach
    </div>
  </div>
</section>

{{-- ============================================================
     MENÚ + CRUD admin: componente Vue (MenuProductos.vue) cargado
     por Vite. Usa las MISMAS clases CSS (menu.css / index.css), las
     MISMAS rutas API de Laravel y el MISMO token CSRF. El buscador,
     los filtros por categoría, la cuadrícula y el modal de producto
     viven dentro del componente. Los scripts clásicos index.js y
     menu.js ya no se cargan en esta página (los archivos se conservan
     en public/js como referencia).
     ============================================================ --}}
<section id="Productos" class="section hp-menu">
  <span class="hp-kicker">Haz tu pedido</span>
  <h2 class="menu-titulo">Menú</h2>
  <p class="menu-subtitulo">Elige una categoría y agrega lo que más te guste</p>

  <div id="vue-menu"></div>

  {{-- ============================================================
       MENÚ ANTERIOR (conectado a la base de datos) — TEMPORALMENTE
       OCULTO porque el menú por categorías de arriba ya está conectado
       a la base de datos. Este bloque (lista plana + búsqueda en
       servidor) se conserva por si se quiere volver a mostrar.
       NO ELIMINAR.
       ============================================================
  <div class="products-filters">
    <input type="text" id="busqueda" placeholder="🔍 Buscar producto por nombre...">
    <select id="filtroCategoria">
      <option value="">Todas las categorías</option>
    </select>
    @if($esAdmin)
      <button class="btn-edit" onclick="abrirModalCrear()">➕ Nuevo Producto</button>
    @endif
  </div>

  <div class="products" id="listaProductos">
    <p class="loading-msg">Cargando menú...</p>
  </div>
  ============================================================ --}}
</section>

{{-- El modal de producto (CRUD admin) vive ahora dentro del componente
    Vue MenuProductos.vue, con el mismo HTML y las mismas clases. --}}

{{-- El modal del carrito vive ahora en el componente Vue CarritoModal.vue
    (mismo HTML, mismas clases, mismas rutas y la misma validación de
    sesión del lado del servidor: 401 → modalAuth de Blade). --}}
<div id="vue-carrito"></div>

{{-- Modal de autenticación: aparece si un usuario sin sesión intenta
     confirmar el pedido o enviarlo por WhatsApp. Usa las páginas de
     login/registro que ya existen; el carrito se conserva en la sesión
     y sigue disponible después de iniciar sesión. --}}
<div id="modalAuth" class="modal">
  <div class="modal-content modal-auth-content">
    <div class="modal-auth-icon" aria-hidden="true">🔒</div>
    <h3>Debes iniciar sesión para continuar</h3>
    <p class="modal-auth-texto">Para confirmar tu pedido necesitas iniciar sesión o crear una cuenta.</p>
    <div class="modal-auth-buttons">
      <a href="{{ route('login') }}" class="btn-auth-login">Iniciar sesión</a>
      <a href="{{ route('register') }}" class="btn-auth-register">Crear cuenta</a>
    </div>
  </div>
</div>

{{-- ============================================================
     CÓMO PEDIR
     ============================================================ --}}
<section class="hp-section hp-pasos" id="como-pedir">
  <div class="hp-container">
    <header class="hp-head" data-reveal>
      <span class="hp-kicker">Fácil y rápido</span>
      <h2>Pedir en El Pirry es <span>muy sencillo</span></h2>
    </header>

    <ol class="hp-steps">
      <li class="hp-step" data-reveal data-delay="1">
        <span class="hp-step-num">1</span>
        <span class="hp-step-icon" aria-hidden="true">🍽️</span>
        <h3>Elige tu menú</h3>
        <p>Explora las categorías o usa el buscador para encontrar tu favorito.</p>
      </li>
      <li class="hp-step" data-reveal data-delay="2">
        <span class="hp-step-num">2</span>
        <span class="hp-step-icon" aria-hidden="true">🛒</span>
        <h3>Agrega al carrito</h3>
        <p>Ajusta las cantidades y revisa tu pedido antes de confirmarlo.</p>
      </li>
      <li class="hp-step" data-reveal data-delay="3">
        <span class="hp-step-num">3</span>
        <span class="hp-step-icon" aria-hidden="true">✅</span>
        <h3>Confirma tu pedido</h3>
        <p>Confírmalo en la página o envíalo por WhatsApp.</p>
      </li>
      <li class="hp-step" data-reveal data-delay="4">
        <span class="hp-step-num">4</span>
        <span class="hp-step-icon" aria-hidden="true">📍</span>
        <h3>Sigue tu pedido</h3>
        <p>Mira el estado en tiempo real desde la sección “Mis pedidos”.</p>
      </li>
    </ol>
  </div>
</section>

{{-- ============================================================
     NOSOTROS + CONTADORES ANIMADOS
     ============================================================ --}}
<section id="Nosotros" class="hp-section hp-nosotros">
  <div class="hp-container hp-about">
    <div class="hp-about-media" data-reveal="left">
      <span class="hp-about-frame" aria-hidden="true"></span>
      <span class="hp-about-ph" aria-hidden="true">🍔</span>
      <img src="{{ $imgNosotros }}" alt="Ambiente de El Pirry" loading="lazy" onerror="this.remove()">
      <span class="hp-about-badge" aria-hidden="true"><strong>8+</strong> años<br>de sabor</span>
    </div>
    <div class="hp-about-text" data-reveal="right">
      <span class="hp-kicker">Nosotros</span>
      <h2>¿Por qué elegir <span>El Pirry</span>?</h2>
      <p>
        Somos la comida rápida de Guayabal: salchipapas, hamburguesas y mucho más,
        preparadas con el sabor de siempre y pensadas para que pedir sea fácil.
      </p>
      <ul class="hp-checks">
        <li>Variedad para todos los antojos</li>
        <li>Pide en línea y sigue tu pedido</li>
        <li>Sabor y calidad en cada bocado</li>
      </ul>
      <a href="#Productos" class="hp-btn hp-btn-primary">Ver Menú Completo <span aria-hidden="true">→</span></a>
    </div>
  </div>

  <div class="hp-container">
    <div class="hp-stats">
      <div class="hp-stat" data-reveal data-delay="1"><h3><span data-count="8" data-suffix="+">8+</span></h3><p>Años de experiencia</p></div>
      <div class="hp-stat" data-reveal data-delay="2"><h3><span data-count="15" data-suffix="k+">15k+</span></h3><p>Clientes felices</p></div>
      <div class="hp-stat" data-reveal data-delay="3"><h3><span data-count="20" data-suffix="+">20+</span></h3><p>Productos en menú</p></div>
      <div class="hp-stat" data-reveal data-delay="4"><h3><span data-count="4.9" data-decimals="1">4.9</span></h3><p>Rating promedio</p></div>
    </div>
  </div>
</section>

{{-- ============================================================
     LLAMADO A LA ACCIÓN
     ============================================================ --}}
<section class="hp-cta" id="pedir-ahora">
  <div class="hp-container hp-cta-inner" data-reveal>
    <div>
      <h2>¿Se te antojó algo? 🍔</h2>
      <p>Arma tu pedido en un minuto y nosotros nos encargamos del resto.</p>
    </div>
    <div class="hp-cta-buttons">
      <a href="#Productos" class="hp-btn hp-btn-light">Ver menú</a>
      <a href="#" onclick="verCarrito(); return false;" class="hp-btn hp-btn-dark">🛒 Mi Pedido</a>
    </div>
  </div>
</section>

@endsection

{{-- Estilos y script de la página de inicio --}}
@push('styles')
<link rel="stylesheet" href="{{ asset('css/menu.css') }}">
<link rel="stylesheet" href="{{ asset('css/home.css') }}">
{{-- Marca la página como "con JS" para que las animaciones de aparición
     solo se apliquen cuando el script está disponible. --}}
<script>document.documentElement.classList.add('hp-js');</script>
@endpush

{{-- menu.js ya no se carga en esta página: el menú lo renderiza
    MenuProductos.vue (el archivo se conserva en public/js). --}}
@push('scripts')
<script src="{{ asset('js/home.js') }}" defer></script>
@endpush
